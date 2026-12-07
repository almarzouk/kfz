import { BillingDocumentEditor } from "@/components/billing/billing-document-editor";

type PageProps = {
  params: Promise<{ id: string }>;
};

export default async function InvoiceDetailPage({ params }: PageProps) {
  const { id } = await params;

  return (
    <BillingDocumentEditor
      documentId={id}
      basePath="/rechnungen"
      listLabel="Rechnungen"
    />
  );
}
