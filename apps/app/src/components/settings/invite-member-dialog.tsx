"use client";

import { MailPlus } from "lucide-react";
import * as React from "react";
import { z } from "zod";
import { Alert } from "@/components/ui/alert";
import { Button } from "@/components/ui/button";
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
  DialogTrigger,
} from "@/components/ui/dialog";
import { FormField } from "@/components/ui/form-field";
import { Label } from "@/components/ui/label";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import { toast } from "@/components/ui/sonner";
import { inviteMember } from "@/lib/api/team";
import type { Role } from "@/lib/api/types";
import { apiFieldErrors, emailSchema, validate, type FieldErrors } from "@/lib/forms";
import { ROLE_LABELS } from "@/lib/labels";
import { errorMessage } from "@/lib/messages";

const schema = z.object({ email: emailSchema, role: z.enum(["owner", "manager"]) });

export function InviteMemberDialog({
  storeId,
  canInviteOwner,
  onInvited,
}: {
  storeId: string;
  canInviteOwner: boolean;
  onInvited: () => void;
}) {
  const [open, setOpen] = React.useState(false);
  const [email, setEmail] = React.useState("");
  const [role, setRole] = React.useState<Role>("manager");
  const [errors, setErrors] = React.useState<FieldErrors>({});
  const [formError, setFormError] = React.useState<string | null>(null);
  const [pending, setPending] = React.useState(false);

  function reset() {
    setEmail("");
    setRole("manager");
    setErrors({});
    setFormError(null);
  }

  async function onSubmit(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const { data, errors: invalid } = validate(schema, { email, role });
    setFormError(null);
    if (!data) {
      setErrors(invalid);
      return;
    }
    setErrors({});
    setPending(true);
    try {
      await inviteMember(storeId, data);
      toast.success(`Convite enviado para ${data.email}.`);
      setOpen(false);
      reset();
      onInvited();
    } catch (error) {
      setErrors(apiFieldErrors(error));
      setFormError(errorMessage(error));
    } finally {
      setPending(false);
    }
  }

  return (
    <Dialog
      open={open}
      onOpenChange={(next) => {
        setOpen(next);
        if (!next) reset();
      }}
    >
      <DialogTrigger asChild>
        <Button>
          <MailPlus aria-hidden /> Convidar
        </Button>
      </DialogTrigger>
      <DialogContent>
        <DialogHeader>
          <DialogTitle>Convidar para a equipe</DialogTitle>
          <DialogDescription>
            A pessoa recebe um e-mail com um link válido por 7 dias.
          </DialogDescription>
        </DialogHeader>
        <form onSubmit={onSubmit} className="flex flex-col gap-4" noValidate>
          {formError ? <Alert variant="danger" title={formError} /> : null}
          <FormField
            label="E-mail"
            name="email"
            type="email"
            autoComplete="off"
            value={email}
            onChange={(event) => setEmail(event.target.value)}
            error={errors.email}
          />
          <div className="flex flex-col gap-2">
            <Label htmlFor="invite-role">Papel</Label>
            <Select value={role} onValueChange={(selectedRole) => setRole(selectedRole as Role)}>
              <SelectTrigger id="invite-role">
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="manager">{ROLE_LABELS.manager}</SelectItem>
                {canInviteOwner ? <SelectItem value="owner">{ROLE_LABELS.owner}</SelectItem> : null}
              </SelectContent>
            </Select>
            {errors.role ? (
              <p className="text-xs text-danger-text">{errors.role.join(" ")}</p>
            ) : null}
            {!canInviteOwner ? (
              <p className="text-xs text-muted">
                Só proprietários podem convidar outros proprietários.
              </p>
            ) : null}
          </div>
          <DialogFooter>
            <Button type="button" variant="ghost" onClick={() => setOpen(false)}>
              Cancelar
            </Button>
            <Button type="submit" loading={pending}>
              Enviar convite
            </Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>
  );
}
