using DoctorEngine.Contracts;
using DoctorEngineApp.Data;
using DoctorEngineApp.Helpers;
using DoctorEngineApp.Hubs;
using DoctorEngineApp.Localization;
using DoctorEngineApp.Models;
using DoctorEngineApp.Services;
using Microsoft.AspNetCore.SignalR;
using Microsoft.EntityFrameworkCore;

namespace DoctorEngine.Api.Infrastructure
{
    /// <summary>
    /// Təmirin canlı izlənməsi: mərhələ dəyişmə (usta), müştəri üçün izləmə məlumatı, bildirişlər.
    /// "Hazırdır" mərhələsində: maşının servis tarixçəsinə qeyd əlavə olunur və müştəridən rəy istənir.
    /// </summary>
    public class RepairTracking
    {
        public const long MaxPhotoBytes = 15L * 1024 * 1024;
        public const int MaxPhotos = 8;
        public static readonly string[] PhotoExtensions = [".jpg", ".jpeg", ".png", ".webp"];

        private readonly AppDbContext _db;
        private readonly AppNotifier _notifier;
        private readonly IHubContext<ReservationHub> _hub;
        private readonly IWebHostEnvironment _env;
        private readonly ILogger<RepairTracking> _logger;

        public RepairTracking(AppDbContext db, AppNotifier notifier, IHubContext<ReservationHub> hub,
                              IWebHostEnvironment env, ILogger<RepairTracking> logger)
        {
            _db = db;
            _notifier = notifier;
            _hub = hub;
            _env = env;
            _logger = logger;
        }

        // ================= MÜŞTƏRİ =================

        /// <summary>Rezervasiyalar → izləmə məlumatı (mərhələlər, şəkillər, rəy vəziyyəti).</summary>
        public async Task<List<RepairTrackDto>> BuildAsync(IReadOnlyList<Reservation> reservations, string? me)
        {
            var ids = reservations.Select(r => r.Id).ToList();
            var stages = await StagesAsync(ids);
            var reviews = await _db.Reviews.AsNoTracking().Where(r => r.ReservationId != null && ids.Contains(r.ReservationId.Value))
                .ToDictionaryAsync(r => r.ReservationId!.Value, r => r.Rating);
            var vehicleIds = reservations.Where(r => r.VehicleId != null).Select(r => r.VehicleId!.Value).Distinct().ToList();
            var vehicles = await _db.Vehicles.AsNoTracking().Where(v => vehicleIds.Contains(v.Id))
                .ToDictionaryAsync(v => v.Id, v => GarageLogic.Name(v));

            return reservations.Select(r =>
            {
                reviews.TryGetValue(r.Id, out var rating);
                var mine = me != null && string.Equals(r.UserName, me, StringComparison.OrdinalIgnoreCase);
                return new RepairTrackDto(r.Id, r.TrackingCode ?? "", L.T(r.Service?.Name), r.DateTime.ToString("dd.MM.yyyy"),
                    r.DateTime.ToString("HH:mm"), r.DateTime.ToString("yyyy-MM-ddTHH:mm:ss"), r.Status,
                    r.Status == "Rejected" ? L.T(r.RejectionReason) : null,
                    r.Stage, stages.TryGetValue(r.Id, out var s) ? s : [],
                    r.VehicleId, r.VehicleId is int vid && vehicles.TryGetValue(vid, out var vn) ? vn : null,
                    mine && r.Stage == RepairStages.Ready && rating == 0, rating == 0 ? null : rating);
            }).ToList();
        }

        public async Task<Dictionary<int, List<RepairStageDto>>> StagesAsync(IReadOnlyCollection<int> reservationIds)
        {
            var rows = await _db.ReservationStages.AsNoTracking().Include(s => s.Photos)
                .Where(s => reservationIds.Contains(s.ReservationId)).OrderBy(s => s.Id).ToListAsync();
            return rows.GroupBy(s => s.ReservationId).ToDictionary(g => g.Key, g => g.Select(ToDto).ToList());
        }

        public static RepairStageDto ToDto(ReservationStage s) =>
            new(s.Id, s.Stage, s.Note, s.CreatedDate.ToString("yyyy-MM-ddTHH:mm:ss"),
                s.Photos.OrderBy(p => p.Id).Select(p => "/uploads/repairs/" + p.Path).ToList());

        // ================= USTA =================

        public async Task<AdminReservationDetailDto?> AdminDetailAsync(int id)
        {
            var r = await _db.Reservations.AsNoTracking().Include(x => x.Service).FirstOrDefaultAsync(x => x.Id == id);
            if (r == null) return null;
            var stages = await StagesAsync([id]);
            string? vehicle = null;
            if (r.VehicleId is int vid)
            {
                var v = await _db.Vehicles.AsNoTracking().FirstOrDefaultAsync(x => x.Id == vid);
                if (v != null) vehicle = $"{GarageLogic.Name(v)} · {v.Year}" + (v.Plate != null ? " · " + v.Plate : "") + (v.Vin != null ? " · VIN " + v.Vin : "");
            }
            return new AdminReservationDetailDto(
                new AdminReservationDto(r.Id, r.FullName ?? "", r.Phone ?? "", r.WhatsApp, r.Service?.Name ?? "",
                    r.DateTime, r.Note, r.Status ?? "", r.RejectionReason, r.Stage),
                r.TrackingCode, r.UserName, vehicle, r.Stage, stages.TryGetValue(id, out var s) ? s : []);
        }

        /// <summary>Yeni mərhələ (və ya eyni mərhələyə əlavə qeyd / şəkil). Xəta varsa — mətn.</summary>
        public async Task<string?> AddStageAsync(int reservationId, string stage, string? note, IReadOnlyList<IFormFile> photos, string by)
        {
            if (!RepairStages.IsValid(stage)) return L.T("Mərhələ düzgün deyil.");
            note = string.IsNullOrWhiteSpace(note) ? null : note.Trim();
            if (note is { Length: > 1000 }) note = note[..1000];
            if (photos.Count > MaxPhotos) return L.T("Ən çox {0} şəkil əlavə etmək olar.", MaxPhotos);
            foreach (var f in photos)
            {
                var ext = Path.GetExtension(f.FileName).ToLowerInvariant();
                if (f.Length == 0 || f.Length > MaxPhotoBytes || !PhotoExtensions.Contains(ext) || !FileSignature.Matches(f, ext))
                    return L.T("Yalnız şəkil (jpg, png, webp, maks. 15 MB) yükləmək olar.");
            }

            var r = await _db.Reservations.Include(x => x.Service).FirstOrDefaultAsync(x => x.Id == reservationId);
            if (r == null) return L.T("Rezervasiya tapılmadı.");
            if (r.Status == "Rejected") return L.T("Rədd edilmiş rezervasiyanın mərhələsi dəyişdirilə bilməz.");

            // Şəkillər
            var saved = new List<string>();
            var folder = Path.Combine(_env.WebRootPath, "uploads", "repairs");
            Directory.CreateDirectory(folder);
            foreach (var f in photos)
            {
                var name = Guid.NewGuid().ToString("N") + Path.GetExtension(f.FileName).ToLowerInvariant();
                await using var stream = new FileStream(Path.Combine(folder, name), FileMode.CreateNew);
                await f.CopyToAsync(stream);
                saved.Add(name);
            }

            var changed = r.Stage != stage;
            if (r.Status == "Pending") r.Status = "Confirmed";   // maşın qəbul edildisə — rezervasiya təsdiqlənmiş sayılır
            r.Stage = stage;
            r.StageUpdatedAt = AzTime.Now;
            var row = new ReservationStage
            {
                ReservationId = r.Id,
                Stage = stage,
                Note = note,
                ByUserName = by,
                CreatedDate = AzTime.Now,
                Photos = saved.Select(p => new ReservationStagePhoto { Path = p }).ToList()
            };
            _db.ReservationStages.Add(row);
            await _db.SaveChangesAsync();

            // Canlı: izləmə səhifələri və admin paneli
            try
            {
                if (r.TrackingCode != null)
                    await _hub.Clients.Group(ReservationHub.TrackGroup(r.TrackingCode)).SendAsync("StageChanged",
                        new { code = r.TrackingCode, id = r.Id, stage, status = r.Status });
                await _hub.Clients.Group(ReservationHub.AdminsGroup).SendAsync("ReservationUpdated",
                    new { id = r.Id, status = r.Status, stage, reason = r.RejectionReason });
            }
            catch (Exception ex) { _logger.LogWarning(ex, "StageChanged göndərilmədi"); }

            // Bildiriş (hər dəyişiklikdə; eyni mərhələyə yalnız şəkil/qeyd əlavə olunanda da)
            if (r.UserName != null)
            {
                var service = L.T(r.Service?.Name) ?? "";
                await _notifier.NotifyAsync(r.UserName, "repair_stage", refId: r.Id, refCode: stage,
                    snippet: note ?? (saved.Count > 0 ? "📷 " + saved.Count : null), args: [service, note ?? ""]);
            }

            if (stage == RepairStages.Ready && changed)
                await OnReadyAsync(r);
            return null;
        }

        /// <summary>Təmir hazırdır: servis tarixçəsinə qeyd + rəy istəyi.</summary>
        private async Task OnReadyAsync(Reservation r)
        {
            if (r.VehicleId is int vid && !await _db.VehicleServiceRecords.AnyAsync(x => x.ReservationId == r.Id))
            {
                var v = await _db.Vehicles.FirstOrDefaultAsync(x => x.Id == vid);
                if (v != null)
                {
                    var notes = await _db.ReservationStages.Where(s => s.ReservationId == r.Id && s.Note != null)
                        .OrderBy(s => s.Id).Select(s => s.Note!).ToListAsync();
                    var serviceName = r.Service?.Name ?? "DoctorEngine";
                    var text = string.Join("\n", notes);
                    _db.VehicleServiceRecords.Add(new VehicleServiceRecord
                    {
                        VehicleId = vid,
                        Kind = serviceName.Contains("yağ", StringComparison.OrdinalIgnoreCase) ? "oil" : "repair",
                        Title = serviceName.Length > 120 ? serviceName[..120] : serviceName,
                        Notes = text.Length == 0 ? null : text.Length > 1000 ? text[..1000] : text,
                        Date = AzTime.Now.Date,
                        Mileage = v.Mileage > 0 ? v.Mileage : null,
                        ReservationId = r.Id,
                        CreatedDate = AzTime.Now
                    });
                    await _db.SaveChangesAsync();
                    GarageLogic.Recalculate(v, await _db.VehicleServiceRecords.AsNoTracking().Where(x => x.VehicleId == vid).ToListAsync());
                    await _db.SaveChangesAsync();
                }
            }

            if (r.UserName != null && !await _db.Reviews.AnyAsync(x => x.ReservationId == r.Id))
                await _notifier.NotifyAsync(r.UserName, "review_request", refId: r.Id, refCode: r.TrackingCode,
                    snippet: L.T(r.Service?.Name), args: [L.T(r.Service?.Name) ?? ""]);
        }
    }
}
