import type { ChannelAuthorizationData } from "pusher-js/types/src/core/auth/options";
import { api } from "@/lib/api/client";
import type { RealtimeConfig } from "@/types/notification";

interface Listener {
  event: string;
  onEvent: () => void;
  onConnectionChange: (connected: boolean) => void;
}

/** Listens to one private Reverb channel. Returns a function that closes the connection. */
export function listen(config: RealtimeConfig, channel: string, { event, onEvent, onConnectionChange }: Listener) {
  let closed = false;
  let close = () => undefined as void;

  void import("pusher-js")
    .then(({ default: Pusher }) => {
      if (closed) return;

      const pusher = new Pusher(config.key, {
        cluster: "",
        wsHost: config.host,
        wsPort: config.port,
        wssPort: config.port,
        forceTLS: config.tls,
        enabledTransports: ["ws", "wss"],
        channelAuthorization: {
          endpoint: "/broadcasting/auth",
          transport: "ajax",
          customHandler: ({ socketId, channelName }, callback) => {
            api<ChannelAuthorizationData>("/broadcasting/auth", {
              method: "POST",
              body: { socket_id: socketId, channel_name: channelName },
              raw: true,
            }).then(
              (data) => callback(null, data),
              (error: Error) => callback(error, null),
            );
          },
        },
      });
      const subscription = pusher.subscribe(channel);

      subscription.bind("pusher:subscription_succeeded", () => onConnectionChange(true));
      subscription.bind("pusher:subscription_error", () => onConnectionChange(false));
      subscription.bind(event, onEvent);
      pusher.connection.bind("state_change", ({ current }: { current: string }) => {
        if (current !== "connected") onConnectionChange(false);
      });
      close = () => pusher.disconnect();
    })
    .catch(() => undefined);

  return () => {
    closed = true;
    close();
  };
}
