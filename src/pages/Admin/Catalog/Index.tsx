import { Head } from "@inertiajs/react";
import { TermManager, type TermManagerProps } from "@/components/catalog/term-manager";

export default function AdminCatalog(props: TermManagerProps) {
  return (
    <>
      <Head title="Clinical lists · Admin" />
      <TermManager area="admin" canManage {...props} />
    </>
  );
}
