import { EmployeeDetailShell } from "@/components/team/employee-detail-shell";

type EmployeeDetailPageProps = {
  params: Promise<{ id: string }>;
};

export default async function EmployeeDetailPage({ params }: EmployeeDetailPageProps) {
  const { id } = await params;

  return <EmployeeDetailShell employeeId={id} />;
}
