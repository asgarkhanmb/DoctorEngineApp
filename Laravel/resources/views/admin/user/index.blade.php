@extends('admin.layout', ['title' => 'İstifadəçilər'])

@section('content')
@include('admin.partials._page-head', ['h' => ['title' => 'İstifadəçilər', 'sub' => 'Qeydiyyatdan keçmiş istifadəçilər və onların rolları.', 'primaryText' => 'Rol ver', 'primaryUrl' => '/Admin/User/AddRole', 'primaryIcon' => 'fa-solid fa-user-shield']])

<div class="adm-card">
    <div class="adm-card__head">
        <span class="text-muted">Cəmi: {{ count($Model) }}</span>
        <div class="adm-search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="search" class="form-control form-control-sm" data-table-search="#userTable" placeholder="Ad, istifadəçi adı, email…" />
        </div>
    </div>
    <div class="adm-table-wrap">
        <table class="adm-table" id="userTable">
            <thead>
                <tr><th>İstifadəçi</th><th>Email</th><th>Rollar</th><th class="adm-actions-col"></th></tr>
            </thead>
            <tbody>
                @foreach ($Model as $u)
                    <tr data-row>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="adm-user__avatar">{{ blank($u->Username) ? '?' : mb_strtoupper(mb_substr($u->Username, 0, 1)) }}</span>
                                <div>
                                    <div class="adm-cell-title">{{ $u->Fullname }}</div>
                                    <div class="adm-cell-sub">&#64;{{ $u->Username }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            {{ $u->Email }}
                            <div class="mt-1">
                                @if ($u->EmailConfirmed)
                                    <span class="adm-badge is-confirmed"><i class="fa-solid fa-check"></i> Təsdiqlənib</span>
                                @else
                                    <span class="adm-badge is-pending"><i class="fa-regular fa-clock"></i> Təsdiqlənməyib</span>
                                @endif
                                @if ($u->IsLockedOut)
                                    <span class="adm-badge is-rejected"><i class="fa-solid fa-lock"></i> Bloklanıb</span>
                                @endif
                            </div>
                        </td>
                        <td>
                            <div class="d-flex flex-wrap gap-1">
                                @foreach ($u->RoleList as $role)
                                    <form action="/Admin/User/RemoveRole" method="post" class="d-inline">
{{ af() }}
                                        <input type="hidden" name="userId" value="{{ $u->Id }}" />
                                        <input type="hidden" name="role" value="{{ $role }}" />
                                        <span class="adm-badge {{ $role == 'Admin' ? 'is-admin' : 'is-neutral' }}">
                                            {{ $role == 'Admin' ? 'Administrator' : ($role == 'Member' ? 'İstifadəçi' : $role) }}
                                            <button type="submit" class="btn btn-link p-0 ms-1 text-reset" title="Rolu sil" aria-label="Rolu sil"
                                                    data-confirm="{{ $u->Username }} istifadəçisindən “{{ $role }}” rolu silinsin?" data-confirm-ok="Bəli, sil" style="font-size:11px;line-height:1">
                                                <i class="fa-solid fa-xmark"></i>
                                            </button>
                                        </span>
                                    </form>
                                @endforeach
                                @if (empty($u->RoleList))
                                    <span class="text-muted">—</span>
                                @endif
                            </div>
                        </td>
                        <td class="adm-actions-col">
                            <a href="/Admin/User/AddRole?userId={{ $u->Id }}" class="adm-act" title="Rol ver" aria-label="Rol ver"><i class="fa-solid fa-user-shield"></i></a>
                            @if ($u->Id !== \App\Support\Me::id())
                                <form action="/Admin/User/Delete" method="post" class="d-inline">
{{ af() }}
                                    <input type="hidden" name="userId" value="{{ $u->Id }}" />
                                    <button type="submit" class="adm-act is-danger" title="İstifadəçini sil" aria-label="İstifadəçini sil"
                                            data-confirm="{{ $u->Username }} istifadəçisi silinsin? Hesab, yazışmalar və qarajı silinəcək; rezervasiya və zəmanətlər qalacaq. Bu əməliyyat geri qaytarılmır." data-confirm-ok="Bəli, sil">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                <tr data-search-empty hidden><td colspan="4"><div class="adm-empty"><i class="fa-solid fa-magnifying-glass"></i>Nəticə tapılmadı</div></td></tr>
            </tbody>
        </table>
    </div>
</div>
@endsection
