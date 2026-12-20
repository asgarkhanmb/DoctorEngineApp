/* SignalR-compatible client over short polling (window.signalR).
   The site JS (chat.js, call.js, call-ring.js, booking.js, admin-live.js, de-features.js) was written for
   ASP.NET Core SignalR; shared hosting (Hostinger) cannot keep WebSockets open, so the same API is served by:
     POST /hub/{hub}/connect          → { connectionId, last }
     GET  /hub/{hub}/poll?id=&after=  → { events: [{ id, method, args }], last }   (410 = connection gone → reconnect)
     POST /hub/{hub}/invoke           { id, method, args } → { result } | { error }
     POST /hub/{hub}/disconnect       { id }
   Supported: HubConnectionBuilder().withUrl().withAutomaticReconnect().configureLogging().build(),
   connection.on/off/invoke/send/start/stop/onreconnecting/onreconnected/onclose, .state, .connectionId. */
(function () {
    "use strict";
    if (window.signalR && window.signalR.__poll) return;

    const State = { Disconnected: "Disconnected", Connecting: "Connecting", Connected: "Connected", Disconnecting: "Disconnecting", Reconnecting: "Reconnecting" };
    const LogLevel = { Trace: 0, Debug: 1, Information: 2, Warning: 3, Error: 4, Critical: 5, None: 6 };

    function token() {
        const m = document.querySelector('meta[name="csrf-token"]');
        if (m) return m.content;
        const i = document.querySelector('input[name="__RequestVerificationToken"]');
        return i ? i.value : "";
    }

    function hubName(url) {
        const path = new URL(url, location.href).pathname.replace(/\/+$/, "");
        return path.substring(path.lastIndexOf("/") + 1);
    }

    async function post(url, body) {
        const res = await fetch(url, {
            method: "POST",
            credentials: "same-origin",
            headers: { "Content-Type": "application/json", "Accept": "application/json", "RequestVerificationToken": token(), "X-Requested-With": "XMLHttpRequest" },
            body: JSON.stringify(body || {})
        });
        let data = null;
        try { data = await res.json(); } catch (e) { /* empty */ }
        if (!res.ok) {
            const err = new Error((data && (data.error || data.message)) || ("HTTP " + res.status));
            err.status = res.status;
            throw err;
        }
        return data || {};
    }

    class HubConnection {
        constructor(url, reconnectDelays) {
            this.baseUrl = "/hub/" + hubName(url);
            this.delays = reconnectDelays;
            this.handlers = {};
            this.state = State.Disconnected;
            this.connectionId = null;
            this._last = 0;
            this._timer = null;
            this._polling = false;
            this._reconnecting = [];
            this._reconnected = [];
            this._closed = [];
            this._fast = false;   // call in progress: poll faster
            this._visibility = () => { if (!document.hidden && this.state === State.Connected) this._schedule(50); };
            document.addEventListener("visibilitychange", this._visibility);
            window.addEventListener("pagehide", () => {
                if (this.connectionId && navigator.sendBeacon) {
                    const fd = new FormData();
                    fd.append("id", this.connectionId);
                    fd.append("__RequestVerificationToken", token());
                    navigator.sendBeacon(this.baseUrl + "/disconnect", fd);
                }
            });
        }

        on(name, fn) { (this.handlers[name.toLowerCase()] = this.handlers[name.toLowerCase()] || []).push(fn); }
        off(name, fn) {
            const k = name.toLowerCase();
            if (!fn) delete this.handlers[k];
            else this.handlers[k] = (this.handlers[k] || []).filter((f) => f !== fn);
        }
        onreconnecting(fn) { this._reconnecting.push(fn); }
        onreconnected(fn) { this._reconnected.push(fn); }
        onclose(fn) { this._closed.push(fn); }

        async start() {
            if (this.state === State.Connected) return;
            this.state = State.Connecting;
            try {
                await this._connect();
            } catch (e) {
                this.state = State.Disconnected;
                throw e;
            }
        }

        async _connect() {
            const r = await post(this.baseUrl + "/connect", {});
            this.connectionId = r.connectionId;
            this._last = r.last || 0;
            this.state = State.Connected;
            this._schedule(r.events && r.events.length ? 0 : this._interval());
            if (r.events) this._dispatch(r.events);
        }

        async stop() {
            const id = this.connectionId;
            clearTimeout(this._timer);
            this.state = State.Disconnected;
            this.connectionId = null;
            if (id) { try { await post(this.baseUrl + "/disconnect", { id }); } catch (e) { /* gone */ } }
            this._closed.forEach((f) => { try { f(); } catch (e) { console.error(e); } });
        }

        async invoke(method, ...args) {
            if (this.state !== State.Connected) throw new Error("Bağlantı yoxdur.");
            const r = await post(this.baseUrl + "/invoke", { id: this.connectionId, method, args });
            if (r.events) this._dispatch(r.events);
            if (r.error) throw new Error(r.error);
            // after an invoke the other side usually answers quickly (calls, typing): poll soon
            this._schedule(400);
            return r.result;
        }

        send(method, ...args) { return this.invoke(method, ...args).then(() => undefined); }

        _interval() {
            if (this._fast) return 700;
            if (document.hidden) return 6000;
            return this.baseUrl.endsWith("/callHub") ? 1500 : 2000;
        }

        _schedule(ms) {
            clearTimeout(this._timer);
            if (this.state !== State.Connected) return;
            this._timer = setTimeout(() => this._poll(), ms);
        }

        _dispatch(events) {
            for (const ev of events) {
                if (ev.id > this._last) this._last = ev.id;
                const k = (ev.method || "").toLowerCase();
                if (k === "__fast") { this._fast = !!(ev.args && ev.args[0]); continue; }
                (this.handlers[k] || []).forEach((fn) => {
                    try { fn.apply(this, ev.args || []); } catch (e) { console.error(e); }
                });
            }
        }

        async _poll() {
            if (this._polling || this.state !== State.Connected) return;
            this._polling = true;
            try {
                const res = await fetch(this.baseUrl + "/poll?id=" + encodeURIComponent(this.connectionId) + "&after=" + this._last,
                    { credentials: "same-origin", headers: { "Accept": "application/json", "X-Requested-With": "XMLHttpRequest" }, cache: "no-store" });
                if (res.status === 410 || res.status === 401) throw Object.assign(new Error("gone"), { gone: true });
                if (!res.ok) throw new Error("HTTP " + res.status);
                const data = await res.json();
                this._dispatch(data.events || []);
                if (data.last > this._last) this._last = data.last;
                this._polling = false;
                this._schedule((data.events && data.events.length) ? 250 : this._interval());
            } catch (e) {
                this._polling = false;
                this._reconnect();
            }
        }

        async _reconnect() {
            if (this.state !== State.Connected) return;
            if (!this.delays) {   // no automatic reconnect: closed
                this.state = State.Disconnected;
                this._closed.forEach((f) => { try { f(); } catch (x) { console.error(x); } });
                return;
            }
            this.state = State.Reconnecting;
            this._reconnecting.forEach((f) => { try { f(); } catch (x) { console.error(x); } });
            for (let i = 0; ; i++) {
                const delay = Array.isArray(this.delays) ? this.delays[Math.min(i, this.delays.length - 1)] : [0, 2000, 10000, 30000][Math.min(i, 3)];
                if (Array.isArray(this.delays) && i >= this.delays.length) {
                    this.state = State.Disconnected;
                    this._closed.forEach((f) => { try { f(); } catch (x) { console.error(x); } });
                    return;
                }
                await new Promise((r) => setTimeout(r, delay));
                if (this.state !== State.Reconnecting) return;
                try {
                    await this._connect();
                    this._reconnected.forEach((f) => { try { f(this.connectionId); } catch (x) { console.error(x); } });
                    return;
                } catch (e) { /* try again */ }
            }
        }
    }

    class HubConnectionBuilder {
        withUrl(url) { this.url = url; return this; }
        withAutomaticReconnect(delays) { this.delays = delays || true; return this; }
        configureLogging() { return this; }
        withHubProtocol() { return this; }
        build() { return new HubConnection(this.url, this.delays === true ? [0, 2000, 10000, 30000, 30000, 30000, 30000, 30000, 30000, 30000] : this.delays); }
    }

    window.signalR = { __poll: true, HubConnectionBuilder, HubConnectionState: State, LogLevel };
})();
