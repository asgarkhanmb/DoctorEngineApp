namespace DoctorEngine.Contracts;
// Tətbiqin öz DTO-ları — API-də surəti: Server/Api/DoctorEngine.Application/Contracts/Garage.cs (dəyişəndə uyğunlaşdırın).
// Mobil tətbiqlərdə surəti var: Mobile/DoctorEngineAndroid/Contracts/Garage.cs və Mobile/DoctorEngineIOS/Contracts/Garage.cs —
// dəyişəndə hər üçünü dəyişin. Tarixlər: "yyyy-MM-dd" (gün) və ya "yyyy-MM-ddTHH:mm:ss" (Bakı vaxtı).

// =====================================================
// "Mənim avtomobilim" (api/v1/garage)
// =====================================================

/// <param name="DueState">ok | soon | due — növbəti yağ dəyişmə / baxım vaxtı.</param>
/// <param name="DueKind">oil | service — hansı vaxt daha yaxındır (DueState ok-dursa null).</param>
public record VehicleDto(int Id, string Make, string Model, int Year, string? Vin, string? Plate, int Mileage,
                         int OilIntervalKm, int OilIntervalMonths, int ServiceIntervalMonths,
                         string? NextOilDate, int? NextOilKm, string? NextServiceDate,
                         string? LastServiceDate, int RecordCount, string DueState, string? DueKind);

/// <param name="NextOilDate">Boş — son yağ dəyişmə qeydindən və intervaldan hesablanır.</param>
public record VehicleRequest(string Make, string Model, int Year, string? Vin, string? Plate, int Mileage,
                             int? OilIntervalKm = null, int? OilIntervalMonths = null, int? ServiceIntervalMonths = null,
                             string? NextOilDate = null, int? NextOilKm = null, string? NextServiceDate = null);

public record MileageRequest(int Mileage);

/// <param name="Kind">oil | service | repair | tires | other</param>
/// <param name="TrackingCode">DoctorEngine-də edilən təmirdirsə — izləmə kodu (təmir səhifəsini açmaq üçün).</param>
public record ServiceRecordDto(int Id, string Kind, string Title, string? Notes, string Date, int? Mileage, decimal? Cost,
                               int? ReservationId, string? TrackingCode);

public record ServiceRecordRequest(string Kind, string Title, string? Notes, string Date, int? Mileage, decimal? Cost);

public record VehicleDetailDto(VehicleDto Vehicle, IReadOnlyList<ServiceRecordDto> Records);

// =====================================================
// Təmirin canlı izlənməsi (api/v1/reservations/mine, /track/{code})
// =====================================================

/// <param name="Stage">Received | Diagnostics | InRepair | Ready</param>
/// <param name="Photos">Serverə nisbi ünvanlar ("/uploads/repairs/...").</param>
public record RepairStageDto(int Id, string Stage, string? Note, string CreatedAt, IReadOnlyList<string> Photos);

/// <param name="Status">Pending | Confirmed | Rejected</param>
/// <param name="Start">Rezervasiyanın vaxtı ISO (təqvimə əlavə etmək üçün).</param>
/// <param name="Stage">Cari təmir mərhələsi (null — hələ başlamayıb).</param>
/// <param name="CanReview">Təmir hazırdır və istifadəçi hələ rəy yazmayıb.</param>
public record RepairTrackDto(int Id, string Code, string Service, string Date, string Time, string Start, string Status, string? Reason,
                             string? Stage, IReadOnlyList<RepairStageDto> Stages, int? VehicleId, string? VehicleName,
                             bool CanReview, int? ReviewRating);

/// <summary>Admin: rezervasiyanın təfərrüatı + mərhələ tarixçəsi.</summary>
public record AdminReservationDetailDto(AdminReservationDto Reservation, string? TrackingCode, string? UserName, string? VehicleName,
                                        string? Stage, IReadOnlyList<RepairStageDto> Stages);

/// <summary>QR skan nəticəsi (usta): Kind — reservation | warranty.</summary>
public record ScanResultDto(string Kind, int Id, string Code, string Title, string? Subtitle);

// =====================================================
// Rəqəmsal zəmanət kartı (api/v1/warranty-cards)
// =====================================================

public record WarrantyCardItemDto(string PartName, int Months, string ExpiresAt, int DaysLeft, bool Expired);

/// <param name="State">active | soon (≤30 gün) | expired — ən gec bitən detala görə.</param>
/// <param name="QrText">QR kodun mətni (link) — skan edəndə kart açılır.</param>
/// <param name="Mine">Kart cari istifadəçiyə bağlıdır.</param>
public record WarrantyCardDto(int Id, string Code, string CustomerFullName, string VehicleModel, int VehicleYear, string? Vin,
                              string Terms, string IssuedAt, string ExpiresAt, int DaysLeft, string State,
                              IReadOnlyList<WarrantyCardItemDto> Items, string QrText, bool Mine);

public record ClaimWarrantyRequest(string Code);

// =====================================================
// Rəy və reytinq (api/v1/reviews)
// =====================================================

/// <param name="Status">Pending | Approved | Rejected</param>
public record ReviewDto(int Id, string UserName, string Name, string? AvatarUrl, int Rating, string? Text, string? ServiceName,
                        string CreatedAt, string Status, string? AdminReply);

/// <param name="Distribution">5 element: 1★ … 5★ sayları (yalnız təsdiqlənmişlər).</param>
public record ReviewPageDto(IReadOnlyList<ReviewDto> Items, bool HasMore, double Average, int Count, IReadOnlyList<int> Distribution);

public record CreateReviewRequest(int? ReservationId, int Rating, string? Text);

public record ModerateReviewRequest(string? Reply);

// =====================================================
// Push cihazları (api/v1/devices)
// =====================================================

/// <param name="Platform">android (FCM) | ios (APNs)</param>
public record DeviceRegisterRequest(string Token, string Platform);
