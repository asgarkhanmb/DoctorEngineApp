using DoctorEngine.Contracts;
using DoctorEngineApp.Data;
using DoctorEngineApp.Hubs;
using DoctorEngineApp.Localization;
using DoctorEngineApp.Web;
using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace DoctorEngineApp.Controllers.Api.V1
{
    /// <summary>
    /// Təmirin canlı izlənməsi — API-dəki (Server/Api ReservationsController + AdminController) ilə eyni marşrutlar,
    /// ki, ortaq JS komponentləri (wwwroot/js/features) hər iki saytda dəyişmədən işləsin.
    /// Sayt cookie ilə (CSRF yoxlanılır), tətbiqlər Bearer ilə.
    /// </summary>
    [ApiController]
    [Produces("application/json")]
    public class RepairsController : ControllerBase
    {
        private readonly AppDbContext _db;
        private readonly RepairTracking _repairs;

        public RepairsController(AppDbContext db, RepairTracking repairs)
        {
            _db = db;
            _repairs = repairs;
        }

        private string? Me => User.Identity?.IsAuthenticated == true ? User.Identity.Name : null;

        [HttpGet("api/v1/reservations/mine")]
        [Authorize]
        public async Task<ActionResult<IReadOnlyList<RepairTrackDto>>> Mine()
        {
            var me = Me!;
            var rows = await _db.Reservations.AsNoTracking().Include(r => r.Service)
                .Where(r => r.UserName == me).OrderByDescending(r => r.DateTime).Take(50).ToListAsync();
            return Ok(await _repairs.BuildAsync(rows, me));
        }

        [HttpGet("api/v1/reservations/mine/{id:int}")]
        [Authorize]
        public async Task<ActionResult<RepairTrackDto>> MineOne(int id)
        {
            var me = Me!;
            var r = await _db.Reservations.AsNoTracking().Include(x => x.Service).FirstOrDefaultAsync(x => x.Id == id && x.UserName == me);
            if (r == null) return NotFound(new ApiError(L.T("Rezervasiya tapılmadı."), 404));
            return Ok((await _repairs.BuildAsync([r], me))[0]);
        }

        [HttpGet("api/v1/reservations/track/{code}")]
        public async Task<ActionResult<RepairTrackDto>> Track(string code)
        {
            if (!ReservationHub.IsValidCode(code)) return NotFound(new ApiError(L.T("Rezervasiya tapılmadı."), 404));
            code = code.ToLowerInvariant();
            var r = await _db.Reservations.AsNoTracking().Include(x => x.Service).FirstOrDefaultAsync(x => x.TrackingCode == code);
            if (r == null) return NotFound(new ApiError(L.T("Rezervasiya tapılmadı."), 404));
            return Ok((await _repairs.BuildAsync([r], Me))[0]);
        }

        /// <summary>Girişsiz edilmiş rezervasiyaları (brauzerdə saxlanmış kodlar) hesaba bağlayır.</summary>
        [HttpPost("api/v1/reservations/mine/claim")]
        [Authorize]
        public async Task<IActionResult> Claim([FromBody] string[] codes)
        {
            var list = (codes ?? []).Where(ReservationHub.IsValidCode).Select(c => c.ToLowerInvariant()).Distinct().Take(50).ToList();
            if (list.Count == 0) return NoContent();
            var me = Me!;
            await _db.Reservations.Where(r => r.TrackingCode != null && list.Contains(r.TrackingCode) && r.UserName == null)
                .ExecuteUpdateAsync(s => s.SetProperty(r => r.UserName, me));
            return NoContent();
        }

        // ================= USTA =================

        [HttpGet("api/v1/admin/reservations/{id:int}")]
        [Authorize(Roles = "Admin")]
        public async Task<ActionResult<AdminReservationDetailDto>> Detail(int id)
        {
            var dto = await _repairs.AdminDetailAsync(id);
            return dto == null ? NotFound(new ApiError(L.T("Rezervasiya tapılmadı."), 404)) : Ok(dto);
        }

        [HttpPost("api/v1/admin/reservations/{id:int}/stage")]
        [Authorize(Roles = "Admin")]
        [RequestSizeLimit(130L * 1024 * 1024)]
        [RequestFormLimits(MultipartBodyLengthLimit = 130L * 1024 * 1024)]
        public async Task<ActionResult<AdminReservationDetailDto>> AddStage(int id, [FromForm] string stage, [FromForm] string? note,
                                                                           [FromForm] List<IFormFile>? photos)
        {
            var error = await _repairs.AddStageAsync(id, stage, note, photos ?? [], User.Identity!.Name!);
            if (error != null) return BadRequest(new ApiError(error, 400));
            return Ok(await _repairs.AdminDetailAsync(id));
        }

        [HttpGet("api/v1/admin/scan")]
        [Authorize(Roles = "Admin")]
        public async Task<ActionResult<ScanResultDto>> Scan([FromQuery] string code)
        {
            var c = (code ?? "").Trim();
            if (ReservationHub.IsValidCode(c))
            {
                c = c.ToLowerInvariant();
                var r = await _db.Reservations.AsNoTracking().Include(x => x.Service).FirstOrDefaultAsync(x => x.TrackingCode == c);
                if (r != null)
                    return Ok(new ScanResultDto("reservation", r.Id, c, r.FullName ?? "", $"{r.Service?.Name} · {r.DateTime:dd.MM.yyyy HH:mm}"));
            }
            var wc = c.ToUpperInvariant();
            var w = await _db.Warranties.AsNoTracking().FirstOrDefaultAsync(x => x.Code == wc && !x.SoftDeleted);
            if (w != null)
                return Ok(new ScanResultDto("warranty", w.Id, w.Code!, w.CustomerFullName ?? "", $"{w.VehicleModel} · {w.VehicleYear}"));
            return NotFound(new ApiError(L.T("Kod tapılmadı."), 404));
        }
    }
}
