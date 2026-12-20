using System.ComponentModel.DataAnnotations;
using Microsoft.EntityFrameworkCore;

namespace DoctorEngineApp.Models
{
    /// <summary>
    /// Təmirin canlı izlənməsi: rezervasiyanın mərhələ tarixçəsi (Qəbul → Diaqnostika → Təmirdə → Hazırdır).
    /// Usta hər mərhələyə qeyd və şəkillər əlavə edir; müştəriyə bildiriş gedir.
    /// </summary>
    [Index(nameof(ReservationId), nameof(Id))]
    public class ReservationStage
    {
        public int Id { get; set; }
        public int ReservationId { get; set; }

        /// <summary><see cref="RepairStages"/>: Received | Diagnostics | InRepair | Ready</summary>
        [Required, MaxLength(16)]
        public string Stage { get; set; } = RepairStages.Received;

        [MaxLength(1000)]
        public string? Note { get; set; }

        [MaxLength(256)]
        public string? ByUserName { get; set; }

        public List<ReservationStagePhoto> Photos { get; set; } = new();

        public DateTime CreatedDate { get; set; } = DateTime.Now;
    }

    /// <summary>Mərhələ şəkli: wwwroot/uploads/repairs/{Path}</summary>
    public class ReservationStagePhoto
    {
        public int Id { get; set; }
        public int StageId { get; set; }

        [Required, MaxLength(300)]
        public string Path { get; set; } = string.Empty;
    }

    public static class RepairStages
    {
        public const string Received = "Received";
        public const string Diagnostics = "Diagnostics";
        public const string InRepair = "InRepair";
        public const string Ready = "Ready";

        public static readonly string[] All = [Received, Diagnostics, InRepair, Ready];

        public static bool IsValid(string? s) => s != null && All.Contains(s);
    }
}
