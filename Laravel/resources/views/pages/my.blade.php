@extends('layouts.app', ['title' => 'Kabinet'])

@section('css')
    <link rel="stylesheet" href="{{ av('/css/de-features.css') }}" />
@endsection

@section('content')
{{-- CSRF: /api/v1/... POST / PUT / DELETE requests use this token (header "RequestVerificationToken") --}}
<form id="def-csrf" hidden>{{ af() }}</form>

<section class="def-page">
    <div class="container" data-def-root></div>
</section>
@endsection

@section('scripts')
    <script src="{{ av('/js/nav-chooser.js') }}"></script>
    <script src="{{ av('/js/features/de-features.js') }}"></script>
    <script>
        (function () {
            const token = () => (document.querySelector("#def-csrf input[name=__RequestVerificationToken]") || {}).value || "";
            async function send(method, path, body, isForm) {
                const headers = { "Accept": "application/json", "Accept-Language": window.DE_LANG || "az", "RequestVerificationToken": token() };
                if (body !== undefined && !isForm) headers["Content-Type"] = "application/json";
                let res;
                try {
                    res = await fetch(path, { method, headers, credentials: "same-origin",
                        body: body === undefined ? undefined : (isForm ? body : JSON.stringify(body)) });
                } catch (e) { throw new Error(deT("Serverə qoşulmaq mümkün olmadı.")); }
                if (res.status === 204) return null;
                let data = null;
                try { data = await res.json(); } catch (e) { }
                if (!res.ok) {
                    const err = new Error((data && (data.error || data.message)) || (res.status === 401 ? deT("Hesabınıza daxil olun.") : deT("Xəta baş verdi. Yenidən cəhd edin.")));
                    err.status = res.status;
                    throw err;
                }
                return data;
            }
            const home = {!! json_attr($home) !!};
            DEF.init({
                api: {
                    get: (p) => send("GET", p),
                    post: (p, b) => send("POST", p, b === undefined ? {} : b),
                    put: (p, b) => send("PUT", p, b),
                    del: (p) => send("DELETE", p),
                    form: (p, fd) => send("POST", p, fd, true),
                    async file(p) {
                        const res = await fetch(p, { credentials: "same-origin" });
                        if (!res.ok) throw new Error(deT("Xəta baş verdi. Yenidən cəhd edin."));
                        const cd = res.headers.get("Content-Disposition") || "", m = cd.match(/filename\*?=(?:UTF-8'')?"?([^";]+)"?/i);
                        return { blob: await res.blob(), name: m ? decodeURIComponent(m[1]) : "fayl" };
                    },
                    upload: (p, fd, progress) => new Promise((resolve, reject) => {
                        const xhr = new XMLHttpRequest();
                        xhr.open("POST", p);
                        xhr.setRequestHeader("RequestVerificationToken", token());
                        xhr.upload.onprogress = (e) => { if (e.lengthComputable && progress) progress(e.loaded / e.total); };
                        xhr.onload = () => {
                            let b = null; try { b = JSON.parse(xhr.responseText); } catch (e) { }
                            xhr.status >= 200 && xhr.status < 300 ? resolve(b) : reject(new Error((b && b.error) || deT("Xəta baş verdi. Yenidən cəhd edin.")));
                        };
                        xhr.onerror = () => reject(new Error(deT("Serverə qoşulmaq mümkün olmadı.")));
                        xhr.send(fd);
                    })
                },
                abs: (u) => u,
                t: (s) => deT(s),
                user: () => ({!! $me ? json_attr($me) : 'null' !!}),
                isAdmin: () => {{ ($me['isAdmin'] ?? false) ? 'true' : 'false' }},
                loginUrl: "/Account/Login?returnUrl=",
                bookUrl: "/Reservation",
                siteUrl: location.origin,
                home: async () => home
            }).start(document.querySelector("[data-def-root]"));
        })();
    </script>
@endsection
