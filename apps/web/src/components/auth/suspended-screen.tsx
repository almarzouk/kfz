"use client";

import Link from "next/link";
import { Button, Card, CardContent, CardHeader, CardTitle } from "@werkstattos/ui";

export function SuspendedScreen() {
  return (
    <div className="flex min-h-screen items-center justify-center bg-surface-canvas p-6">
      <Card className="w-full max-w-lg text-center">
        <CardHeader>
          <CardTitle>Konto vorübergehend gesperrt</CardTitle>
        </CardHeader>
        <CardContent className="space-y-4">
          <p className="text-sm text-slate-600">
            Ihr Werkstatt-Konto wurde vorübergehend gesperrt. Bitte wenden Sie
            sich an den Support oder aktualisieren Sie Ihre Abrechnung.
          </p>
          <Link href="mailto:support@localhost">
            <Button variant="outline">Support kontaktieren</Button>
          </Link>
        </CardContent>
      </Card>
    </div>
  );
}
