<?php

declare(strict_types=1);

namespace Modules\IAM\Infrastructure\Services;

use Modules\IAM\Application\Port\AccountNotifier;
use Modules\IAM\Domain\ValueObject\Role;
use Modules\Shared\Domain\Email;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email as MimeEmail;

/**
 * E-mails transacionais do IAM. Enviados pelo Messenger (transporte Doctrine), então só saem após o commit.
 */
final readonly class MailerAccountNotifier implements AccountNotifier
{
    public function __construct(
        private MailerInterface $mailer,
        #[Autowire('%env(FRONTEND_URL)%')] private string $frontendUrl,
        #[Autowire('%env(MAILER_FROM)%')] private string $from,
    ) {
    }

    public function sendEmailVerification(Email $to, string $name, string $token): void
    {
        $url = $this->url('/verificar-email', ['token' => $token]);
        $this->send($to, 'Confirme seu e-mail na VitrineIA', 'Confirme seu e-mail', [
            "Olá, {$name}!",
            'Falta só confirmar seu e-mail para começar a usar a VitrineIA.',
        ], 'Confirmar e-mail', $url, 'O link vale por 48 horas. Se você não criou uma conta, ignore este e-mail.');
    }

    public function sendPasswordReset(Email $to, string $name, string $token): void
    {
        $url = $this->url('/redefinir-senha', ['token' => $token]);
        $this->send($to, 'Redefinição de senha da VitrineIA', 'Redefina sua senha', [
            "Olá, {$name}!",
            'Recebemos um pedido para redefinir a senha da sua conta.',
        ], 'Criar nova senha', $url, 'O link vale por 1 hora. Se não foi você, ignore este e-mail: sua senha continua a mesma.');
    }

    public function sendInvitation(Email $to, string $storeName, string $inviterName, Role $role, string $token, \DateTimeImmutable $expiresAt): void
    {
        $url = $this->url('/convite/'.$token, []);
        $roleLabel = Role::Owner === $role ? 'Owner' : 'Manager';
        $this->send($to, "{$inviterName} convidou você para {$storeName} na VitrineIA", 'Você recebeu um convite', [
            "{$inviterName} convidou você para fazer parte da equipe de {$storeName} na VitrineIA como {$roleLabel}.",
        ], 'Aceitar convite', $url, 'O convite expira em '.$expiresAt->setTimezone(new \DateTimeZone('America/Sao_Paulo'))->format('d/m/Y \à\s H:i').'.');
    }

    /**
     * @param array<string, string> $query
     */
    private function url(string $path, array $query): string
    {
        return rtrim($this->frontendUrl, '/').$path.([] === $query ? '' : '?'.http_build_query($query));
    }

    /**
     * @param list<string> $paragraphs
     */
    private function send(Email $to, string $subject, string $title, array $paragraphs, string $callToAction, string $url, string $footer): void
    {
        $text = implode("\n\n", [...$paragraphs, "{$callToAction}: {$url}", $footer, 'Equipe VitrineIA']);

        $escape = static fn (string $value) => htmlspecialchars($value, \ENT_QUOTES);
        $body = implode('', array_map(static fn (string $paragraph) => '<p style="margin:0 0 16px;color:#B8B3C7;font-size:15px;line-height:1.6">'.$escape($paragraph).'</p>', $paragraphs));
        $html = <<<HTML
            <!doctype html><html lang="pt-BR"><body style="margin:0;background:#1E1A2E;font-family:Inter,Arial,sans-serif">
            <table width="100%" cellpadding="0" cellspacing="0" style="padding:32px 16px"><tr><td align="center">
            <table width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#28233E;border:1px solid #40394F;border-radius:16px;padding:32px">
            <tr><td>
              <p style="margin:0 0 24px;color:#F59E0B;font-weight:700;font-size:18px">VitrineIA</p>
              <h1 style="margin:0 0 16px;color:#FFFFFF;font-size:22px">{$escape($title)}</h1>
              {$body}
              <p style="margin:24px 0"><a href="{$escape($url)}" style="background:#F59E0B;color:#1E1A2E;text-decoration:none;font-weight:600;padding:12px 20px;border-radius:10px;display:inline-block">{$escape($callToAction)}</a></p>
              <p style="margin:0;color:#8A8399;font-size:13px;line-height:1.5">{$escape($footer)}</p>
            </td></tr></table>
            </td></tr></table></body></html>
            HTML;

        $this->mailer->send(
            new MimeEmail()
                ->from(Address::create($this->from))
                ->to(new Address($to->value))
                ->subject($subject)
                ->text($text)
                ->html($html),
        );
    }
}
