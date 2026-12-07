import type { Meta, StoryObj } from "@storybook/react";
import { Badge } from "./badge";
import { Button } from "./button";

const meta = {
  title: "UI/Button",
  component: Button,
  parameters: { layout: "centered" },
} satisfies Meta<typeof Button>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Default: Story = {
  args: { children: "Speichern" },
};

export const Secondary: Story = {
  args: { children: "Abbrechen", variant: "secondary" },
};

export const Outline: Story = {
  args: { children: "Export", variant: "outline" },
};

export const BadgeVariants: StoryObj = {
  render: () => (
    <div className="flex flex-wrap gap-2 p-4">
      <Badge variant="status-anfrage">Anfrage</Badge>
      <Badge variant="status-termin">Termin</Badge>
      <Badge variant="status-kva">KVA wartet</Badge>
      <Badge variant="status-in-arbeit">In Arbeit</Badge>
      <Badge variant="status-fertig">Fertig</Badge>
      <Badge variant="status-storniert">Storniert</Badge>
    </div>
  ),
};
