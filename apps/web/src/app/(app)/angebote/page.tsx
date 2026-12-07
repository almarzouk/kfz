import { BillingDocumentList } from "@/components/billing/billing-document-list";

export default function QuotesPage() {
  return (
    <BillingDocumentList
      type="quote"
      basePath="/angebote"
      title="Angebote"
      description="Kostenvoranschläge erstellen, prüfen und versenden."
    />
  );
}
