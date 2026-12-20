<?php
namespace App\Http\Controllers\Admin;

use Illuminate\Support\Facades\DB;

class DashboardController extends AdminBase
{
    public function index()
    {
        $today = (new \DateTime(now_az()))->setTime(0, 0);
        $t = $today->format('Y-m-d H:i:s');
        $tomorrow = (clone $today)->modify('+1 day')->format('Y-m-d H:i:s');
        $weekAgo = (clone $today)->modify('-7 day')->format('Y-m-d H:i:s');
        $m = (object)[
            'PendingReservations' => DB::table('Reservations')->where('Status', 'Pending')->count(),
            'TodayReservations' => DB::table('Reservations')->where('DateTime', '>=', $t)->where('DateTime', '<', $tomorrow)->where('Status', '!=', 'Rejected')->count(),
            'TotalReservations' => DB::table('Reservations')->count(),
            'MessagesLast7Days' => DB::table('ContactMessages')->where('CreatedDate', '>=', $weekAgo)->count(),
            'TotalMessages' => DB::table('ContactMessages')->count(),
            'ChatMessagesToday' => DB::table('ChatMessages')->where('CreatedDate', '>=', $t)->count(),
            'Users' => DB::table('AspNetUsers')->count(),
            'Warranties' => DB::table('Warranties')->count(),
            'UpcomingReservations' => DB::table('Reservations as r')->leftJoin('Services as s', 's.Id', '=', 'r.ServiceId')
                ->where('r.DateTime', '>=', $t)->where('r.Status', '!=', 'Rejected')->orderBy('r.DateTime')->limit(6)
                ->get(['r.Id', 'r.FullName', 'r.Phone', 'r.WhatsApp', 's.Name as ServiceName', 'r.DateTime', 'r.Status'])->all(),
            'LatestMessages' => DB::table('ContactMessages')->orderByDesc('CreatedDate')->limit(5)->get()->all(),
            'LatestChat' => DB::table('ChatMessages')->where('SoftDeleted', 0)->orderByDesc('Id')->limit(5)->get()->all(),
        ];
        return $this->page('dashboard.index', $m);
    }
}
