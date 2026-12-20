using DoctorEngineApp.Data;
using DoctorEngineApp.Helpers;
using DoctorEngineApp.Models;
using Microsoft.EntityFrameworkCore;
using Microsoft.Extensions.DependencyInjection;
using Microsoft.Extensions.Hosting;

namespace DoctorEngineApp.Services
{
    /// <summary>
    /// Xatırlatmalar (30 dəqiqədən bir, yalnız gündüz 10:00–20:00 Bakı vaxtı):
    ///  • rezervasiyadan bir gün əvvəl;
    ///  • qarajdakı maşının yağ dəyişmə / baxım vaxtı çatanda (14 gün / 1000 km qalmış və vaxtı keçəndə);
    ///  • zəmanətin bitməsinə 30 və 7 gün qalmış.
    /// Hər xatırlatma bir dəfə gedir (ReminderLogs). Bildiriş tətbiqin "ürək" bölməsinə yazılır və push ilə gəlir.
    /// </summary>
    public class ReminderWorker : BackgroundService
    {
        private readonly IServiceScopeFactory _scopes;
        private readonly ILogger<ReminderWorker> _logger;

        public ReminderWorker(IServiceScopeFactory scopes, ILogger<ReminderWorker> logger)
        {
            _scopes = scopes;
            _logger = logger;
        }

        protected override async Task ExecuteAsync(CancellationToken stoppingToken)
        {
            try { await Task.Delay(TimeSpan.FromMinutes(1), stoppingToken); } catch { return; }
            using var timer = new PeriodicTimer(TimeSpan.FromMinutes(30));
            do
            {
                try { await RunOnceAsync(stoppingToken); }
                catch (OperationCanceledException) { return; }
                catch (Exception ex) { _logger.LogError(ex, "Xatırlatmalar göndərilmədi"); }
            }
            while (await timer.WaitForNextTickAsync(stoppingToken));
        }

        public async Task RunOnceAsync(CancellationToken ct)
        {
            var now = AzTime.Now;
            if (now.Hour < 10 || now.Hour >= 20) return;   // gecə narahat etmirik

            using var scope = _scopes.CreateScope();
            var db = scope.ServiceProvider.GetRequiredService<AppDbContext>();
            var notifier = scope.ServiceProvider.GetRequiredService<AppNotifier>();

            async Task<bool> Once(string key)
            {
                if (await db.ReminderLogs.AnyAsync(r => r.Key == key, ct)) return false;
                db.ReminderLogs.Add(new ReminderLog { Key = key, SentAt = now });
                try { await db.SaveChangesAsync(ct); return true; }
                catch (DbUpdateException) { db.ChangeTracker.Clear(); return false; }   // başqa proses artıq göndərib
            }

            // ---------- 1. Sabahkı rezervasiyalar ----------
            var tomorrow = now.Date.AddDays(1);
            var reservations = await db.Reservations.AsNoTracking().Include(r => r.Service)
                .Where(r => r.UserName != null && r.Status != "Rejected" && r.DateTime >= tomorrow && r.DateTime < tomorrow.AddDays(1))
                .ToListAsync(ct);
            foreach (var r in reservations)
            {
                if (!await Once("res:" + r.Id)) continue;
                await notifier.NotifyAsync(r.UserName!, "reservation_reminder", refId: r.Id, refCode: r.TrackingCode,
                    snippet: $"{r.Service?.Name} · {r.DateTime:dd.MM.yyyy HH:mm}",
                    args: [r.Service?.Name ?? "", r.DateTime.ToString("dd.MM HH:mm")]);
            }

            // ---------- 2. Maşınlar: yağ dəyişmə / baxım ----------
            var vehicles = await db.Vehicles.AsNoTracking()
                .Where(v => v.NextOilDate != null || v.NextOilKm != null || v.NextServiceDate != null)
                .ToListAsync(ct);
            foreach (var v in vehicles)
            {
                var (state, kind) = GarageLogic.Due(v);
                if (state == "ok" || kind == null) continue;
                var target = kind == "oil"
                    ? (v.NextOilDate?.ToString("dd.MM.yyyy") ?? "") + (v.NextOilKm is int km ? (v.NextOilDate != null ? " / " : "") + km.ToString("N0").Replace(",", " ") + " km" : "")
                    : v.NextServiceDate?.ToString("dd.MM.yyyy") ?? "";
                // Hər hədəf (tarix/km) üçün "tezliklə" və "vaxtı keçdi" bir dəfə
                var key = $"veh:{v.Id}:{kind}:{(kind == "oil" ? $"{v.NextOilDate:yyyyMMdd}-{v.NextOilKm}" : $"{v.NextServiceDate:yyyyMMdd}")}:{state}";
                if (!await Once(key)) continue;
                await notifier.NotifyAsync(v.UserName, "vehicle_due", refId: v.Id, refCode: kind,
                    snippet: $"{GarageLogic.Name(v)} · {target}", args: [GarageLogic.Name(v), kind, target]);
            }

            // ---------- 3. Zəmanətlər ----------
            var warranties = await db.Warranties.AsNoTracking().Include(w => w.Items)
                .Where(w => w.UserName != null && !w.SoftDeleted).ToListAsync(ct);
            foreach (var w in warranties)
            {
                foreach (var item in w.Items ?? new())
                {
                    var expires = w.CreatedDate.Date.AddMonths(item.WarrantyMonth);
                    var days = (expires - now.Date).Days;
                    if (days <= 0 || days > 30) continue;
                    var mark = days <= 7 ? 7 : 30;
                    if (!await Once($"war:{item.Id}:{mark}")) continue;
                    await notifier.NotifyAsync(w.UserName!, "warranty_expiring", refId: w.Id, refCode: w.Code,
                        snippet: $"{item.PartName} · {expires:dd.MM.yyyy}", args: [item.PartName, days.ToString()]);
                }
            }
        }
    }
}
