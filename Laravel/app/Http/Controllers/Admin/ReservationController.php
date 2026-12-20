<?php
namespace App\Http\Controllers\Admin;

use App\Services\ReservationService as RS;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReservationController extends AdminBase
{
    public function index()
    {
        return $this->page('reservation.index', DB::table('Reservations as r')->leftJoin('Services as s', 's.Id', '=', 'r.ServiceId')
            ->get(['r.Id', 'r.FullName', 'r.Phone', 'r.WhatsApp', 's.Name as ServiceName', 'r.DateTime', 'r.Note', 'r.Status', 'r.RejectionReason'])->all());
    }

    public function confirmPost($id) { RS::confirm($this->int($id)); return $this->toIndex('Reservation'); }

    public function reject($id) { return $this->page('reservation.reject', null, ['Id' => $this->int($id)]); }

    public function rejectPost(Request $r, $id)
    {
        $reason = trim((string)$r->input('reason'));
        if ($reason === '') return $this->invalid(['reason' => 'İmtina səbəbini yazın.']);
        RS::reject($this->int($id), $reason);
        return $this->toIndex('Reservation');
    }

    public function deletePost($id) { RS::delete($this->int($id)); return $this->toIndex('Reservation'); }
}
