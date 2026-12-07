import { BillingDocumentList } from "@/components/billing/billing-document-list";

export default function InvoicesPage() {
  return (
    <BillingDocumentList
      type="invoice"
      basePath="/rechnungen"
      title="Rechnungen"
      description="Rechnungen und Gutschriften verwalten, finalisieren und versenden."
    />
  );
}
