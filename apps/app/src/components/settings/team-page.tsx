"use client";

import { LogOut, MailPlus, MoreHorizontal, RefreshCw, Trash2, UserCog, Users } from "lucide-react";
import { useRouter } from "next/navigation";
import * as React from "react";
import { ConfirmDialog } from "@/components/confirm-dialog";
import { EmptyState } from "@/components/empty-state";
import { NoPermission } from "@/components/no-permission";
import { NoStore } from "@/components/no-store";
import { PageHeader } from "@/components/page-header";
import { InviteMemberDialog } from "@/components/settings/invite-member-dialog";
import { Alert } from "@/components/ui/alert";
import { Avatar, AvatarFallback } from "@/components/ui/avatar";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";
import { Label } from "@/components/ui/label";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import { Skeleton } from "@/components/ui/skeleton";
import { toast } from "@/components/ui/sonner";
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from "@/components/ui/table";
import {
  changeMemberRole,
  leaveStore,
  listInvitations,
  listMembers,
  removeMember,
  resendInvitation,
  revokeInvitation,
} from "@/lib/api/team";
import type { Invitation, Member, Role } from "@/lib/api/types";
import { useAuth } from "@/lib/auth/auth-provider";
import { ROLE_LABELS } from "@/lib/labels";
import { errorMessage } from "@/lib/messages";
import { formatDate, initials } from "@/lib/utils";
import { DASHBOARD_HOME } from "@/lib/routes";

type Load<T> =
  { kind: "loading" } | { kind: "ready"; data: T } | { kind: "error"; message: string };

export function RoleBadge({ role }: { role: Role }) {
  return <Badge variant={role === "owner" ? "primary" : "accent"}>{ROLE_LABELS[role]}</Badge>;
}

function TableSkeleton({ rows = 3 }: { rows?: number }) {
  return (
    <div className="flex flex-col gap-3" role="status" aria-label="Carregando">
      {Array.from({ length: rows }, (_, index) => (
        <Skeleton key={index} className="h-12 w-full" />
      ))}
    </div>
  );
}

export function TeamPage() {
  const { activeStore } = useAuth();
  // Remonta ao trocar de loja: limpa listas e diálogos da loja anterior.
  return <TeamPageContent key={activeStore?.storeId ?? "none"} />;
}

function TeamPageContent() {
  const { activeStore, can, user, reloadMe } = useAuth();
  const router = useRouter();
  const storeId = activeStore?.storeId ?? null;

  const [members, setMembers] = React.useState<Load<Member[]>>({ kind: "loading" });
  const [invitations, setInvitations] = React.useState<Load<Invitation[]>>({ kind: "loading" });
  const [version, setVersion] = React.useState(0);
  const reload = React.useCallback(() => setVersion((currentVersion) => currentVersion + 1), []);

  const canView = can("member.view");
  const canInvite = can("member.invite.manager") || can("member.invite.owner");

  React.useEffect(() => {
    if (!storeId || !canView) return;
    const controller = new AbortController();
    const fail = (set: (s: Load<never>) => void) => (error: unknown) => {
      if (error instanceof DOMException && error.name === "AbortError") return;
      set({ kind: "error", message: errorMessage(error) });
    };
    listMembers(storeId, controller.signal)
      .then((data) => setMembers({ kind: "ready", data }))
      .catch(fail(setMembers));
    listInvitations(storeId, controller.signal)
      .then((data) =>
        setInvitations({
          kind: "ready",
          data: data.filter((invitation) => invitation.status === "pending"),
        }),
      )
      .catch(fail(setInvitations));
    return () => controller.abort();
  }, [storeId, canView, version]);

  // Dialogs
  const [roleTarget, setRoleTarget] = React.useState<Member | null>(null);
  const [newRole, setNewRole] = React.useState<Role>("manager");
  const [removeTarget, setRemoveTarget] = React.useState<Member | null>(null);
  const [revokeTarget, setRevokeTarget] = React.useState<Invitation | null>(null);
  const [leaveOpen, setLeaveOpen] = React.useState(false);
  const [busyInvitation, setBusyInvitation] = React.useState<string | null>(null);

  if (!activeStore || !storeId) {
    return (
      <>
        <PageHeader title="Equipe" />
        <NoStore />
      </>
    );
  }

  if (!canView) {
    return (
      <>
        <PageHeader title="Equipe" />
        <NoPermission />
      </>
    );
  }

  const canRemove = (member: Member) =>
    member.role === "owner" ? can("member.remove.owner") : can("member.remove.manager");

  async function handleChangeRole() {
    if (!roleTarget || !storeId) return;
    try {
      await changeMemberRole(storeId, roleTarget.userId, newRole);
      toast.success(`${roleTarget.name} agora é ${ROLE_LABELS[newRole].toLowerCase()}.`);
      setRoleTarget(null);
      reload();
      if (roleTarget.userId === user?.id) await reloadMe();
    } catch (error) {
      toast.error(errorMessage(error));
    }
  }

  async function handleRemove() {
    if (!removeTarget || !storeId) return;
    try {
      await removeMember(storeId, removeTarget.userId);
      toast.success(`${removeTarget.name} foi removido da loja.`);
      setRemoveTarget(null);
      reload();
    } catch (error) {
      toast.error(errorMessage(error));
    }
  }

  async function handleLeave() {
    if (!storeId) return;
    try {
      await leaveStore(storeId);
      toast.success(`Você saiu de ${activeStore?.storeName}.`);
      setLeaveOpen(false);
      await reloadMe();
      router.replace(DASHBOARD_HOME);
    } catch (error) {
      toast.error(
        errorMessage(error, {
          last_owner:
            "Você é o único proprietário. Promova outra pessoa a proprietário antes de sair.",
        }),
      );
    }
  }

  async function handleResend(invitation: Invitation) {
    if (!storeId) return;
    setBusyInvitation(invitation.id);
    try {
      await resendInvitation(storeId, invitation.id);
      toast.success(`Convite reenviado para ${invitation.email}.`);
      reload();
    } catch (error) {
      toast.error(errorMessage(error));
    } finally {
      setBusyInvitation(null);
    }
  }

  async function handleRevoke() {
    if (!revokeTarget || !storeId) return;
    try {
      await revokeInvitation(storeId, revokeTarget.id);
      toast.success(`Convite para ${revokeTarget.email} revogado.`);
      setRevokeTarget(null);
      reload();
    } catch (error) {
      toast.error(errorMessage(error));
    }
  }

  return (
    <>
      <PageHeader
        title="Equipe"
        description={`Quem tem acesso a ${activeStore.storeName}.`}
        actions={
          <>
            <Button variant="ghost" onClick={() => setLeaveOpen(true)}>
              <LogOut aria-hidden /> Sair da loja
            </Button>
            {canInvite ? (
              <InviteMemberDialog
                storeId={storeId}
                canInviteOwner={can("member.invite.owner")}
                onInvited={reload}
              />
            ) : null}
          </>
        }
      />

      <div className="flex flex-col gap-6">
        <Card>
          <CardHeader>
            <CardTitle className="text-base">Membros</CardTitle>
          </CardHeader>
          <CardContent>
            {members.kind === "loading" ? (
              <TableSkeleton />
            ) : members.kind === "error" ? (
              <Alert variant="danger" title="Não foi possível carregar a equipe.">
                {members.message}{" "}
                <button type="button" className="text-primary underline" onClick={reload}>
                  Tentar de novo
                </button>
              </Alert>
            ) : members.data.length === 0 ? (
              <EmptyState icon={Users} title="Nenhum membro ainda" />
            ) : (
              <Table>
                <TableHeader>
                  <TableRow>
                    <TableHead>Nome</TableHead>
                    <TableHead className="hidden md:table-cell">E-mail</TableHead>
                    <TableHead>Papel</TableHead>
                    <TableHead className="hidden sm:table-cell">Desde</TableHead>
                    <TableHead className="w-12">
                      <span className="sr-only">Ações</span>
                    </TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {members.data.map((member) => {
                    const isSelf = member.userId === user?.id;
                    const showRole = can("member.role.change");
                    const showRemove = !isSelf && canRemove(member);
                    return (
                      <TableRow key={member.userId}>
                        <TableCell>
                          <div className="flex items-center gap-3">
                            <Avatar className="size-8">
                              <AvatarFallback>{initials(member.name)}</AvatarFallback>
                            </Avatar>
                            <div className="flex min-w-0 flex-col">
                              <span className="truncate font-medium">
                                {member.name}
                                {isSelf ? (
                                  <span className="ml-2 text-xs text-muted">(você)</span>
                                ) : null}
                              </span>
                              <span className="truncate text-xs text-muted md:hidden">
                                {member.email}
                              </span>
                            </div>
                          </div>
                        </TableCell>
                        <TableCell className="hidden text-muted md:table-cell">
                          {member.email}
                        </TableCell>
                        <TableCell>
                          <RoleBadge role={member.role} />
                        </TableCell>
                        <TableCell className="hidden text-muted sm:table-cell">
                          {formatDate(member.joinedAt)}
                        </TableCell>
                        <TableCell>
                          {showRole || showRemove ? (
                            <DropdownMenu>
                              <DropdownMenuTrigger asChild>
                                <Button
                                  variant="ghost"
                                  size="icon"
                                  aria-label={`Ações para ${member.name}`}
                                >
                                  <MoreHorizontal aria-hidden />
                                </Button>
                              </DropdownMenuTrigger>
                              <DropdownMenuContent align="end">
                                {showRole ? (
                                  <DropdownMenuItem
                                    onSelect={() => {
                                      setNewRole(member.role === "owner" ? "manager" : "owner");
                                      setRoleTarget(member);
                                    }}
                                  >
                                    <UserCog aria-hidden /> Alterar papel
                                  </DropdownMenuItem>
                                ) : null}
                                {showRemove ? (
                                  <DropdownMenuItem
                                    className="text-danger-text"
                                    onSelect={() => setRemoveTarget(member)}
                                  >
                                    <Trash2 aria-hidden /> Remover da loja
                                  </DropdownMenuItem>
                                ) : null}
                              </DropdownMenuContent>
                            </DropdownMenu>
                          ) : null}
                        </TableCell>
                      </TableRow>
                    );
                  })}
                </TableBody>
              </Table>
            )}
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle className="text-base">Convites pendentes</CardTitle>
            <CardDescription>
              Convites expiram em 7 dias. Reenviar gera um novo link.
            </CardDescription>
          </CardHeader>
          <CardContent>
            {invitations.kind === "loading" ? (
              <TableSkeleton rows={2} />
            ) : invitations.kind === "error" ? (
              <Alert variant="danger" title="Não foi possível carregar os convites.">
                {invitations.message}
              </Alert>
            ) : invitations.data.length === 0 ? (
              <EmptyState
                icon={MailPlus}
                title="Nenhum convite pendente"
                description={canInvite ? "Convide alguém para ajudar a cuidar da loja." : undefined}
              />
            ) : (
              <Table>
                <TableHeader>
                  <TableRow>
                    <TableHead>E-mail</TableHead>
                    <TableHead>Papel</TableHead>
                    <TableHead className="hidden sm:table-cell">Expira em</TableHead>
                    <TableHead className="text-right">
                      <span className="sr-only">Ações</span>
                    </TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {invitations.data.map((invitation) => (
                    <TableRow key={invitation.id}>
                      <TableCell className="font-medium break-all">{invitation.email}</TableCell>
                      <TableCell>
                        <RoleBadge role={invitation.role} />
                      </TableCell>
                      <TableCell className="hidden text-muted sm:table-cell">
                        {formatDate(invitation.expiresAt)}
                      </TableCell>
                      <TableCell>
                        {canInvite ? (
                          <div className="flex justify-end gap-1">
                            <Button
                              variant="ghost"
                              size="sm"
                              loading={busyInvitation === invitation.id}
                              onClick={() => void handleResend(invitation)}
                              aria-label={`Reenviar convite para ${invitation.email}`}
                            >
                              {busyInvitation === invitation.id ? null : <RefreshCw aria-hidden />}
                              <span className="hidden sm:inline">Reenviar</span>
                            </Button>
                            <Button
                              variant="ghost"
                              size="sm"
                              className="text-danger-text"
                              onClick={() => setRevokeTarget(invitation)}
                              aria-label={`Revogar convite para ${invitation.email}`}
                            >
                              <Trash2 aria-hidden />
                              <span className="hidden sm:inline">Revogar</span>
                            </Button>
                          </div>
                        ) : null}
                      </TableCell>
                    </TableRow>
                  ))}
                </TableBody>
              </Table>
            )}
          </CardContent>
        </Card>
      </div>

      <ConfirmDialog
        open={roleTarget !== null}
        onOpenChange={(open) => !open && setRoleTarget(null)}
        title="Alterar papel"
        description={`Escolha o novo papel de ${roleTarget?.name ?? ""}.`}
        confirmLabel="Salvar"
        variant="primary"
        onConfirm={handleChangeRole}
      >
        <div className="flex flex-col gap-2">
          <Label htmlFor="new-role">Papel</Label>
          <Select
            value={newRole}
            onValueChange={(selectedRole) => setNewRole(selectedRole as Role)}
          >
            <SelectTrigger id="new-role">
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              <SelectItem value="owner">{ROLE_LABELS.owner}</SelectItem>
              <SelectItem value="manager">{ROLE_LABELS.manager}</SelectItem>
            </SelectContent>
          </Select>
          <p className="text-xs text-muted">
            Proprietários gerenciam cobrança, papéis e podem excluir a loja. Gerentes operam a loja
            e convidam outros gerentes.
          </p>
        </div>
      </ConfirmDialog>

      <ConfirmDialog
        open={removeTarget !== null}
        onOpenChange={(open) => !open && setRemoveTarget(null)}
        title="Remover membro"
        description={`${removeTarget?.name ?? ""} perde o acesso a ${activeStore.storeName} imediatamente.`}
        confirmLabel="Remover"
        onConfirm={handleRemove}
      />

      <ConfirmDialog
        open={revokeTarget !== null}
        onOpenChange={(open) => !open && setRevokeTarget(null)}
        title="Revogar convite"
        description={`O link enviado para ${revokeTarget?.email ?? ""} deixa de funcionar.`}
        confirmLabel="Revogar"
        onConfirm={handleRevoke}
      />

      <ConfirmDialog
        open={leaveOpen}
        onOpenChange={setLeaveOpen}
        title="Sair da loja"
        description={`Você perde o acesso a ${activeStore.storeName}. Para voltar, precisará de um novo convite.`}
        confirmLabel="Sair da loja"
        onConfirm={handleLeave}
      />
    </>
  );
}
