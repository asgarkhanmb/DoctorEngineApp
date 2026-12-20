using DoctorEngine.Contracts;
using DoctorEngineApp.Data;
using DoctorEngineApp.Helpers;
using DoctorEngineApp.Localization;
using DoctorEngineApp.Models;
using DoctorEngineApp.Services;
using Microsoft.AspNetCore.Authentication.JwtBearer;
using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace DoctorEngine.Api.Controllers.V1
{
    /// <summary>
    /// "Mənim avtomobilim" (qaraj): maşınlar (marka, model, il, VIN, yürüş) və servis tarixçəsi.
    /// Növbəti yağ dəyişmə / baxım vaxtı qeydlərdən hesablanır; vaxtı çatanda ReminderWorker bildiriş göndərir.
    /// Hər istifadəçi yalnız öz maşınlarını görür.
    /// </summary>
    [ApiController]
    [Route("api/v1/garage")]
    [Produces("application/json")]
    [Authorize(AuthenticationSchemes = JwtBearerDefaults.AuthenticationScheme)]
    [IgnoreAntiforgeryToken]
    public class GarageController : ControllerBase
    {
        private const int MaxVehicles = 20;
        private readonly AppDbContext _db;

        public GarageController(AppDbContext db) => _db = db;

        private string Me => User.Identity!.Name!;

        // ================= MAŞINLAR =================

        [HttpGet]
        public async Task<ActionResult<IReadOnlyList<VehicleDto>>> List()
        {
            var me = Me;
            var vehicles = await _db.Vehicles.AsNoTracking().Where(v => v.UserName == me).OrderBy(v => v.Id).ToListAsync();
            var ids = vehicles.Select(v => v.Id).ToList();
            var stats = await _db.VehicleServiceRecords.Where(r => ids.Contains(r.VehicleId))
                .GroupBy(r => r.VehicleId)
                .Select(g => new { Id = g.Key, Count = g.Count(), Last = g.Max(r => r.Date) })
                .ToDictionaryAsync(x => x.Id);
            return Ok(vehicles.Select(v =>
            {
                stats.TryGetValue(v.Id, out var s);
                return GarageLogic.ToDto(v, s?.Last, s?.Count ?? 0);
            }).ToList());
        }

        [HttpGet("{id:int}")]
        public async Task<ActionResult<VehicleDetailDto>> Get(int id)
        {
            var v = await Find(id);
            if (v == null) return NotFoundError();
            return Ok(await DetailAsync(v));
        }

        [HttpPost]
        public async Task<ActionResult<VehicleDetailDto>> Create([FromBody] VehicleRequest request)
        {
            var me = Me;
            if (await _db.Vehicles.CountAsync(v => v.UserName == me) >= MaxVehicles)
                return Error(400, L.T("Ən çox {0} maşın əlavə etmək olar.", MaxVehicles));

            var v = new Vehicle { UserName = me, CreatedDate = AzTime.Now, MileageUpdatedAt = AzTime.Now };
            var error = Apply(v, request);
            if (error != null) return Error(400, error);

            _db.Vehicles.Add(v);
            await _db.SaveChangesAsync();
            return Ok(await DetailAsync(v));
        }

        [HttpPut("{id:int}")]
        public async Task<ActionResult<VehicleDetailDto>> Update(int id, [FromBody] VehicleRequest request)
        {
            var v = await Find(id, track: true);
            if (v == null) return NotFoundError();
            var error = Apply(v, request);
            if (error != null) return Error(400, error);
            await _db.SaveChangesAsync();
            return Ok(await DetailAsync(v));
        }

        /// <summary>Yürüşü tez yeniləmək (ana kartdan).</summary>
        [HttpPut("{id:int}/mileage")]
        public async Task<ActionResult<VehicleDto>> Mileage(int id, [FromBody] MileageRequest request)
        {
            var v = await Find(id, track: true);
            if (v == null) return NotFoundError();
            if (request.Mileage is < 0 or > 3_000_000) return Error(400, L.T("Yürüş düzgün deyil."));
            v.Mileage = request.Mileage;
            v.MileageUpdatedAt = AzTime.Now;
            await _db.SaveChangesAsync();
            return Ok((await DetailAsync(v)).Vehicle);
        }

        [HttpDelete("{id:int}")]
        public async Task<IActionResult> Delete(int id)
        {
            var v = await Find(id, track: true);
            if (v == null) return NotFoundError();
            await _db.VehicleServiceRecords.Where(r => r.VehicleId == id).ExecuteDeleteAsync();
            await _db.Reservations.Where(r => r.VehicleId == id).ExecuteUpdateAsync(s => s.SetProperty(r => r.VehicleId, (int?)null));
            _db.Vehicles.Remove(v);
            await _db.SaveChangesAsync();
            return NoContent();
        }

        // ================= SERVİS TARİXÇƏSİ =================

        [HttpPost("{id:int}/records")]
        public async Task<ActionResult<VehicleDetailDto>> AddRecord(int id, [FromBody] ServiceRecordRequest request)
        {
            var v = await Find(id, track: true);
            if (v == null) return NotFoundError();
            var r = new VehicleServiceRecord { VehicleId = id, CreatedDate = AzTime.Now };
            var error = Apply(r, request);
            if (error != null) return Error(400, error);
            _db.VehicleServiceRecords.Add(r);
            await _db.SaveChangesAsync();
            await RecalculateAsync(v);
            return Ok(await DetailAsync(v));
        }

        [HttpPut("records/{recordId:int}")]
        public async Task<ActionResult<VehicleDetailDto>> UpdateRecord(int recordId, [FromBody] ServiceRecordRequest request)
        {
            var (r, v) = await FindRecord(recordId);
            if (r == null || v == null) return NotFoundError();
            var error = Apply(r, request);
            if (error != null) return Error(400, error);
            await _db.SaveChangesAsync();
            await RecalculateAsync(v);
            return Ok(await DetailAsync(v));
        }

        [HttpDelete("records/{recordId:int}")]
        public async Task<ActionResult<VehicleDetailDto>> DeleteRecord(int recordId)
        {
            var (r, v) = await FindRecord(recordId);
            if (r == null || v == null) return NotFoundError();
            _db.VehicleServiceRecords.Remove(r);
            await _db.SaveChangesAsync();
            await RecalculateAsync(v);
            return Ok(await DetailAsync(v));
        }

        // ================= KÖMƏKÇİLƏR =================

        private async Task<Vehicle?> Find(int id, bool track = false)
        {
            var me = Me;
            var q = _db.Vehicles.Where(v => v.Id == id && v.UserName == me);
            return await (track ? q : q.AsNoTracking()).FirstOrDefaultAsync();
        }

        private async Task<(VehicleServiceRecord?, Vehicle?)> FindRecord(int recordId)
        {
            var r = await _db.VehicleServiceRecords.FirstOrDefaultAsync(x => x.Id == recordId);
            if (r == null) return (null, null);
            return (r, await Find(r.VehicleId, track: true));
        }

        private async Task RecalculateAsync(Vehicle v)
        {
            var records = await _db.VehicleServiceRecords.AsNoTracking().Where(r => r.VehicleId == v.Id).ToListAsync();
            GarageLogic.Recalculate(v, records);
            await _db.SaveChangesAsync();
        }

        private async Task<VehicleDetailDto> DetailAsync(Vehicle v)
        {
            var records = await _db.VehicleServiceRecords.AsNoTracking().Where(r => r.VehicleId == v.Id)
                .OrderByDescending(r => r.Date).ThenByDescending(r => r.Id).ToListAsync();
            var resIds = records.Where(r => r.ReservationId != null).Select(r => r.ReservationId!.Value).ToList();
            var codes = await _db.Reservations.Where(r => resIds.Contains(r.Id)).Select(r => new { r.Id, r.TrackingCode })
                .ToDictionaryAsync(x => x.Id, x => x.TrackingCode);
            return new VehicleDetailDto(
                GarageLogic.ToDto(v, records.FirstOrDefault()?.Date, records.Count),
                records.Select(r => GarageLogic.ToDto(r, r.ReservationId is int rid && codes.TryGetValue(rid, out var c) ? c : null)).ToList());
        }

        private static string? Apply(Vehicle v, VehicleRequest r)
        {
            var make = r.Make?.Trim() ?? "";
            var model = r.Model?.Trim() ?? "";
            if (make.Length is 0 or > 60) return L.T("Markanı daxil edin.");
            if (model.Length is 0 or > 60) return L.T("Modeli daxil edin.");
            if (r.Year < 1950 || r.Year > AzTime.Now.Year + 1) return L.T("İl düzgün deyil.");
            if (r.Mileage is < 0 or > 3_000_000) return L.T("Yürüş düzgün deyil.");
            var vin = GarageLogic.CleanVin(r.Vin);
            if (vin != null && !GarageLogic.IsValidVin(vin)) return L.T("VIN 17 simvol olmalıdır (I, O, Q hərfləri olmur).");

            v.Make = make;
            v.Model = model;
            v.Year = r.Year;
            v.Vin = vin;
            v.Plate = string.IsNullOrWhiteSpace(r.Plate) ? null : r.Plate.Trim().ToUpperInvariant()[..Math.Min(20, r.Plate.Trim().Length)];
            if (r.Mileage != v.Mileage)
            {
                v.Mileage = r.Mileage;
                v.MileageUpdatedAt = AzTime.Now;
            }
            if (r.OilIntervalKm is int km) v.OilIntervalKm = Math.Clamp(km, 1000, 50000);
            if (r.OilIntervalMonths is int om) v.OilIntervalMonths = Math.Clamp(om, 1, 36);
            if (r.ServiceIntervalMonths is int sm) v.ServiceIntervalMonths = Math.Clamp(sm, 1, 48);
            // Əl ilə verilmiş növbəti vaxtlar (boş göndərilsə — dəyişmir)
            if (GarageLogic.ParseDay(r.NextOilDate) is DateTime nod) v.NextOilDate = nod;
            if (r.NextOilKm is int nok and > 0) v.NextOilKm = nok;
            if (GarageLogic.ParseDay(r.NextServiceDate) is DateTime nsd) v.NextServiceDate = nsd;
            return null;
        }

        private static string? Apply(VehicleServiceRecord rec, ServiceRecordRequest r)
        {
            var kind = GarageLogic.Kinds.Contains(r.Kind) ? r.Kind : "other";
            var title = r.Title?.Trim() ?? "";
            if (title.Length is 0 or > 120) return L.T("Başlığı daxil edin.");
            if (GarageLogic.ParseDay(r.Date) is not DateTime date) return L.T("Tarix düzgün deyil.");
            if (date > AzTime.Now.Date.AddDays(1)) return L.T("Gələcək tarix seçmək olmaz.");
            if (r.Mileage is < 0 or > 3_000_000) return L.T("Yürüş düzgün deyil.");
            if (r.Cost is < 0 or > 10_000_000) return L.T("Məbləğ düzgün deyil.");

            rec.Kind = kind;
            rec.Title = title;
            rec.Notes = string.IsNullOrWhiteSpace(r.Notes) ? null : r.Notes.Trim()[..Math.Min(1000, r.Notes.Trim().Length)];
            rec.Date = date;
            rec.Mileage = r.Mileage;
            rec.Cost = r.Cost;
            return null;
        }

        private ObjectResult NotFoundError() => Error(404, L.T("Maşın tapılmadı."));
        private ObjectResult Error(int code, string message) => StatusCode(code, new ApiError(message, code));
    }
}
