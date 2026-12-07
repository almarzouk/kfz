import { Badge, Card, CardContent, CardHeader, CardTitle } from "@werkstattos/ui";

export default function Home() {
  return (
    <main className="mx-auto max-w-4xl p-8">
      <Card>
        <CardHeader>
          <CardTitle>Platform Admin</CardTitle>
        </CardHeader>
        <CardContent>
          <Badge variant="secondary">T01 scaffold</Badge>
        </CardContent>
      </Card>
    </main>
  );
}
