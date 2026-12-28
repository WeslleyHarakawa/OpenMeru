// OpenMeru Mail service worker: shows push notifications for new mail.
// Paths are relative to the worker's scope, so it works at the domain root and under a folder (/mail/).
const SCOPE = self.registration.scope; // "https://example.com/" or "https://example.com/mail/"
const ICON = new URL("assets/icon-192.png", SCOPE).href;

self.addEventListener("install", () => self.skipWaiting());
self.addEventListener("activate", (event) => event.waitUntil(self.clients.claim()));

self.addEventListener("push", (event) => {
  let data = {};
  try { data = event.data ? event.data.json() : {}; } catch (e) { data = { body: event.data && event.data.text() }; }
  event.waitUntil(Promise.all([
    self.registration.showNotification(data.title || "OpenMeru Mail", {
      body: data.body || "",
      icon: data.icon || ICON,
      badge: data.icon || ICON,
      tag: data.tag || "openmeru-mail",
      data: { url: data.url || SCOPE }
    }),
    // Open OpenMeru Mail tabs refresh their list right away.
    self.clients.matchAll({ type: "window", includeUncontrolled: true }).then((list) => {
      list.forEach((client) => client.postMessage({ type: "new-mail" }));
    })
  ]));
});

self.addEventListener("notificationclick", (event) => {
  event.notification.close();
  const url = new URL((event.notification.data && event.notification.data.url) || SCOPE, self.location.origin).href;
  event.waitUntil(
    self.clients.matchAll({ type: "window", includeUncontrolled: true }).then((list) => {
      for (const client of list) {
        // Only a tab showing the webmail can open the message; any other page would ignore it.
        // "/" and "/mail" are the same screen (openmeru.com serves it at both).
        const screen = (address) => new URL(address).pathname.replace(/\/(mail)?\/?$/, "/");
        if (screen(client.url) === screen(url) && "focus" in client) {
          client.postMessage({ type: "open", url });
          return client.focus();
        }
      }
      return self.clients.openWindow(url);
    })
  );
});
