import { z } from "zod";

export const conditionSchema = z.object({
  field: z.enum(["vehicle.status", "customer.reachable_via"]),
  op: z.enum(["eq", "neq", "any"]),
  value: z.union([z.string(), z.array(z.string())]),
});

export const messageSendParamsSchema = z.object({
  channel: z.enum(["email", "sms"]),
  template: z.string().min(1, "Vorlage erforderlich"),
  fallback_channel: z.enum(["email", "sms"]).nullable().optional(),
});

export const taskCreateParamsSchema = z.object({
  title: z.string().min(1, "Titel erforderlich"),
  assign_role: z.string().optional(),
});

export const stepSchema = z.discriminatedUnion("action", [
  z.object({
    offset_days: z.number().int(),
    action: z.literal("message.send"),
    params: messageSendParamsSchema,
  }),
  z.object({
    offset_days: z.number().int(),
    action: z.literal("task.create"),
    params: taskCreateParamsSchema,
  }),
]);

export const triggerSchema = z.object({
  type: z.enum([
    "schedule.service_due",
    "schedule.hu_due",
    "service.recorded",
    "invoice.overdue",
    "invoice.first_finalized",
  ]),
  service_type: z.string().optional(),
  offsets_days: z.array(z.number().int()).optional(),
});

export const goalSchema = z
  .object({
    type: z.literal("appointment.booked"),
    service_types: z.array(z.string()).min(1),
    window: z.literal("occurrence"),
    cancels_pending: z.boolean(),
  })
  .nullable();

export const channelPolicySchema = z
  .object({
    quiet_hours: z
      .object({
        enabled: z.boolean(),
        start: z.string(),
        end: z.string(),
      })
      .optional(),
    max_msgs_per_customer_per_week: z.number().int().min(1).max(20).optional(),
  })
  .nullable()
  .optional();

export const automationRuleFormSchema = z.object({
  name: z.string().min(1, "Name erforderlich").max(120),
  trigger: triggerSchema,
  conditions: z.array(conditionSchema),
  steps: z.array(stepSchema).min(1, "Mindestens ein Schritt erforderlich"),
  goal: goalSchema,
  channel_policy: channelPolicySchema,
  attribution_days: z.number().int().min(1).max(365),
});

export type AutomationRuleFormValues = z.infer<typeof automationRuleFormSchema>;

export const defaultInspectionRuleForm = (): AutomationRuleFormValues => ({
  name: "Inspektion-Erinnerung",
  trigger: {
    type: "schedule.service_due",
    service_type: "inspection",
    offsets_days: [-21, -3],
  },
  conditions: [
    { field: "vehicle.status", op: "eq", value: "active" },
    { field: "customer.reachable_via", op: "any", value: ["email", "sms"] },
  ],
  steps: [
    {
      offset_days: -21,
      action: "message.send",
      params: { channel: "email", template: "inspection_reminder_21" },
    },
    {
      offset_days: -3,
      action: "message.send",
      params: { channel: "sms", template: "inspection_reminder_3" },
    },
  ],
  goal: {
    type: "appointment.booked",
    service_types: ["inspection"],
    window: "occurrence",
    cancels_pending: true,
  },
  channel_policy: {
    quiet_hours: { enabled: true, start: "20:00", end: "08:00" },
    max_msgs_per_customer_per_week: 2,
  },
  attribution_days: 30,
});
