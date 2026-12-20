<?php
namespace App\Http\Controllers\Admin;

use App\Support\Identity;
use App\Support\Me;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserController extends AdminBase
{
    public function index()
    {
        $now = gmdate('Y-m-d H:i:s');
        $roles = [];
        foreach (DB::table('AspNetUserRoles as ur')->join('AspNetRoles as r', 'r.Id', '=', 'ur.RoleId')->get(['ur.UserId', 'r.Name']) as $x) $roles[$x->UserId][] = $x->Name;
        $list = [];
        foreach (DB::table('AspNetUsers')->orderBy('UserName')->get() as $u) {
            $list[] = (object)['Id' => $u->Id, 'Fullname' => $u->FullName, 'Email' => $u->Email ?? '', 'Username' => $u->UserName ?? '',
                'EmailConfirmed' => (bool)$u->EmailConfirmed, 'IsLockedOut' => $u->LockoutEnd && substr($u->LockoutEnd, 0, 19) > $now,
                'RoleList' => $roles[$u->Id] ?? []];
        }
        return $this->page('user.index', $list);
    }

    private function lists(): array
    {
        return ['users' => DB::table('AspNetUsers')->orderBy('UserName')->get(['Id', 'UserName'])->all(),
            'roles' => DB::table('AspNetRoles')->orderBy('Name')->get(['Id', 'Name'])->all()];
    }

    public function addRole(Request $r) { return $this->page('user.add-role', (object)['UsernameId' => $r->query('userId'), 'RoleId' => null], $this->lists()); }

    public function addRolePost(Request $r)
    {
        $err = $this->check(['UsernameId' => ['required' => 'İstifadəçi seçin'], 'RoleId' => ['required' => 'Rol seçin']], $r);
        if ($err) return $this->invalid($err);
        $user = Identity::findById($r->input('UsernameId'));
        $role = DB::table('AspNetRoles')->where('Id', $r->input('RoleId'))->first();
        if (!$user || !$role) return $this->invalid(['_' => 'İstifadəçi və ya rol tapılmadı.']);
        if (DB::table('AspNetUserRoles')->where('UserId', $user->Id)->where('RoleId', $role->Id)->exists())
            return $this->invalid(['_' => "{$user->UserName} artıq \"{$role->Name}\" roluna malikdir."]);
        DB::table('AspNetUserRoles')->insert(['UserId' => $user->Id, 'RoleId' => $role->Id]);
        return $this->toIndex('User')->with('Success', "{$user->UserName} istifadəçisinə \"{$role->Name}\" rolu verildi.");
    }

    public function removeRolePost(Request $r)
    {
        $user = Identity::findById($r->input('userId'));
        if (!$user) abort(404);
        $roleName = (string)$r->input('role');
        if ($roleName === 'Admin' && $user->Id === Me::id()) return $this->toIndex('User')->with('Error', 'Öz admin rolunuzu silə bilməzsiniz.');
        $role = DB::table('AspNetRoles')->where('NormalizedName', mb_strtoupper($roleName))->first();
        if ($role) DB::table('AspNetUserRoles')->where('UserId', $user->Id)->where('RoleId', $role->Id)->delete();
        return $this->toIndex('User')->with('Success', "{$user->UserName} istifadəçisindən \"{$roleName}\" rolu silindi.");
    }

    /**
     * Deletes a user: the account, logins, personal chats, garage, social data.
     * Reservations / warranties / reviews / reels stay (service history) but are unlinked: their user name becomes
     * NULL or "~silinib-…" (a name nobody can register), so a new account with the same name gets nothing.
     */
    public function deletePost(Request $r)
    {
        $user = Identity::findById((string)$r->input('userId'));
        if (!$user) return $this->toIndex('User')->with('Error', 'İstifadəçi tapılmadı.');
        if ($user->Id === Me::id()) return $this->toIndex('User')->with('Error', 'Öz hesabınızı silə bilməzsiniz.');
        $adminRole = DB::table('AspNetRoles')->where('NormalizedName', 'ADMIN')->value('Id');
        if ($adminRole && DB::table('AspNetUserRoles')->where('UserId', $user->Id)->where('RoleId', $adminRole)->exists()
            && DB::table('AspNetUserRoles')->where('RoleId', $adminRole)->count() <= 1)
            return $this->toIndex('User')->with('Error', 'Sonuncu administratoru silmək olmaz.');

        $name = (string)$user->UserName;
        $low = mb_strtolower($name);
        $gone = '~silinib-' . substr(md5($user->Id), 0, 8);
        $is = fn ($q, string $col) => $q->whereRaw('lower("' . $col . '") = ?', [$low]);
        $t = fn (string $table) => DB::table($table);

        DB::transaction(function () use ($user, $low, $gone, $is, $t) {
            // chat: direct chats with this user, the user's support conversation, the user's messages
            $direct = $t('ChatGroups')->where('IsDirect', 1)->get(['Id', 'DirectKey'])
                ->filter(fn ($g) => in_array($low, explode('|', (string)$g->DirectKey), true))->pluck('Id')->all();
            $directKeys = array_map(fn ($id) => 'd:' . $id, $direct);
            $msgIds = $t('ChatMessages')->where(function ($q) use ($low, $directKeys) {
                $q->whereRaw('lower("UserName") = ?', [$low])->orWhereRaw('lower("ConversationUserName") = ?', [$low]);
                if ($directKeys) $q->orWhereIn('ConversationUserName', $directKeys);
            })->pluck('Id')->all();
            foreach (array_chunk($msgIds, 500) as $chunk) {
                $t('ChatReactions')->whereIn('MessageId', $chunk)->delete();
                $t('ChatMessages')->whereIn('Id', $chunk)->delete();
            }
            if ($direct) { $t('ChatGroupMembers')->whereIn('GroupId', $direct)->delete(); $t('ChatGroups')->whereIn('Id', $direct)->delete(); }
            $is($t('ChatConversations'), 'UserName')->delete();
            foreach (['ChatReactions', 'ChatClears', 'ChatGroupMembers', 'DeviceTokens', 'PushSubscriptions', 'HubConnections',
                         'Notifications', 'ReelLikes', 'ReelSaves', 'ReelCommentLikes', 'ReelComments'] as $table)
                $is($t($table), 'UserName')->delete();
            $is($t('Notifications'), 'ActorUserName')->delete();
            $t('RefreshTokens')->where('UserId', $user->Id)->delete();

            // garage
            $vehicles = $is($t('Vehicles'), 'UserName')->pluck('Id')->all();
            if ($vehicles) {
                $t('VehicleServiceRecords')->whereIn('VehicleId', $vehicles)->delete();
                $t('Reservations')->whereIn('VehicleId', $vehicles)->update(['VehicleId' => null]);
                $t('Vehicles')->whereIn('Id', $vehicles)->delete();
            }

            // service history stays, unlinked
            $is($t('Reservations'), 'UserName')->update(['UserName' => null]);
            $is($t('Warranties'), 'UserName')->update(['UserName' => null]);
            $is($t('ReservationStages'), 'ByUserName')->update(['ByUserName' => null]);
            $is($t('Reviews'), 'UserName')->update(['UserName' => $gone]);
            $is($t('Reels'), 'AuthorUserName')->update(['AuthorUserName' => $gone]);
            $is($t('ChatGroups'), 'CreatedBy')->update(['CreatedBy' => $gone]);

            // the account (roles, claims, logins, tokens: ON DELETE CASCADE)
            $t('AspNetUserRoles')->where('UserId', $user->Id)->delete();
            $t('AspNetUsers')->where('Id', $user->Id)->delete();
        });
        return $this->toIndex('User')->with('Success', "{$name} istifadəçisi silindi.");
    }
}
