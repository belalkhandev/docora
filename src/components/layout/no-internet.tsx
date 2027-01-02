import { WifiOff } from "lucide-react";
import { useSyncExternalStore } from "react";

function subscribe(listener: () => void) {
  window.addEventListener("online", listener);
  window.addEventListener("offline", listener);
  return () => {
    window.removeEventListener("online", listener);
    window.removeEventListener("offline", listener);
  };
}

/** Tells why nothing opens or saves. */
export function NoInternet() {
  const isOnline = useSyncExternalStore(subscribe, () => navigator.onLine, () => true);

  return (
    <span role="status">
      {isOnline ? null : (
        <span className="flex h-9 items-center gap-1.5 rounded-full bg-rose-50 px-3 text-xs font-semibold text-rose-700">
          <WifiOff className="h-4 w-4 shrink-0" />
          No internet
        </span>
      )}
    </span>
  );
}
