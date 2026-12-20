using DoctorEngine.Contracts;
using DoctorEngineApp.Helpers;
using DoctorEngineApp.Models;

namespace DoctorEngineApp.Services
{
    /// <summary>Qaraj hesablamaları: növbəti yağ dəyişmə / baxım vaxtı və "vaxtı çatır" vəziyyəti.</summary>
    public static class GarageLogic
    {
        public const int SoonDays = 14;
        public const int SoonKm = 1000;

        public static readonly string[] Kinds = ["oil", "service", "repair", "tires", "other"];

        /// <summary>Son yağ dəyişmə və baxım qeydlərinə görə növbəti vaxtları yenidən hesablayır.</summary>
        public static void Recalculate(Vehicle v, IEnumerable<VehicleServiceRecord> records)
        {
            var list = records.ToList();
            var oil = list.Where(r => r.Kind == "oil").OrderByDescending(r => r.Date).ThenByDescending(r => r.Id).FirstOrDefault();
            if (oil != null)
            {
                v.NextOilDate = oil.Date.Date.AddMonths(Math.Max(1, v.OilIntervalMonths));
                v.NextOilKm = oil.Mileage is int km ? km + Math.Max(500, v.OilIntervalKm) : null;
            }
            var service = list.Where(r => r.Kind == "service").OrderByDescending(r => r.Date).ThenByDescending(r => r.Id).FirstOrDefault();
            if (service != null)
                v.NextServiceDate = service.Date.Date.AddMonths(Math.Max(1, v.ServiceIntervalMonths));

            // Yürüş: ən böyük qeyd edilmiş dəyər
            var maxKm = list.Where(r => r.Mileage != null).Select(r => r.Mileage!.Value).DefaultIfEmpty(0).Max();
            if (maxKm > v.Mileage)
            {
                v.Mileage = maxKm;
                v.MileageUpdatedAt = AzTime.Now;
            }
        }

        /// <returns>(ok|soon|due, oil|service|null)</returns>
        public static (string State, string? Kind) Due(Vehicle v)
        {
            var today = AzTime.Now.Date;
            var best = ("ok", (string?)null);
            int Rank(string s) => s switch { "due" => 2, "soon" => 1, _ => 0 };
            void Consider(string state, string kind)
            {
                if (Rank(state) > Rank(best.Item1)) best = (state, kind);
            }

            if (v.NextOilDate is DateTime od)
            {
                var days = (od.Date - today).Days;
                Consider(days <= 0 ? "due" : days <= SoonDays ? "soon" : "ok", "oil");
            }
            if (v.NextOilKm is int okm && v.Mileage > 0)
            {
                var left = okm - v.Mileage;
                Consider(left <= 0 ? "due" : left <= SoonKm ? "soon" : "ok", "oil");
            }
            if (v.NextServiceDate is DateTime sd)
            {
                var days = (sd.Date - today).Days;
                Consider(days <= 0 ? "due" : days <= SoonDays ? "soon" : "ok", "service");
            }
            return best;
        }

        public static string Name(Vehicle v) => $"{v.Make} {v.Model}".Trim();

        public static VehicleDto ToDto(Vehicle v, DateTime? lastService, int recordCount)
        {
            var (state, kind) = Due(v);
            return new VehicleDto(v.Id, v.Make, v.Model, v.Year, v.Vin, v.Plate, v.Mileage,
                v.OilIntervalKm, v.OilIntervalMonths, v.ServiceIntervalMonths,
                Day(v.NextOilDate), v.NextOilKm, Day(v.NextServiceDate),
                Day(lastService), recordCount, state, kind);
        }

        public static ServiceRecordDto ToDto(VehicleServiceRecord r, string? trackingCode) =>
            new(r.Id, r.Kind, r.Title, r.Notes, r.Date.ToString("yyyy-MM-dd"), r.Mileage, r.Cost, r.ReservationId, trackingCode);

        public static string? Day(DateTime? d) => d?.ToString("yyyy-MM-dd");

        public static DateTime? ParseDay(string? s) =>
            DateTime.TryParseExact(s, "yyyy-MM-dd", System.Globalization.CultureInfo.InvariantCulture,
                System.Globalization.DateTimeStyles.None, out var d) ? d : null;

        /// <summary>VIN: 17 simvol, I/O/Q yoxdur. Boşdursa null.</summary>
        public static string? CleanVin(string? vin)
        {
            var v = (vin ?? "").Trim().ToUpperInvariant().Replace(" ", "");
            return v.Length == 0 ? null : v;
        }

        public static bool IsValidVin(string vin) =>
            vin.Length == 17 && vin.All(c => (c is >= 'A' and <= 'Z' or >= '0' and <= '9') && c is not ('I' or 'O' or 'Q'));
    }
}
