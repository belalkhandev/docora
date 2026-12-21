import { Head } from "@inertiajs/react";
import { TermManager, type TermManagerProps } from "@/components/catalog/term-manager";

export default function OrgCatalog(props: TermManagerProps & { canManage: boolean }) {
  return (
    <>
      <Head title="Clinical lists · Docora" />
      <TermManager area="org" {...props} />
    </>
  );
}
