using DoctorEngine.Contracts;

namespace DoctorEngineAndroid.Services;

/// <summary>
/// Qaraj, təmir izləmə, zəmanət kartları, rəylər, əlaqə, push cihazı — API çağırışları.
/// </summary>
public class CareClient
{
    private readonly ApiClient _api;

    public CareClient(ApiClient api) => _api = api;

    // ================= QARAJ =================

    public Task<List<VehicleDto>> VehiclesAsync() => _api.GetAsync<List<VehicleDto>>("api/v1/garage");
    public Task<VehicleDetailDto> VehicleAsync(int id) => _api.GetAsync<VehicleDetailDto>($"api/v1/garage/{id}");
    public Task<VehicleDetailDto> CreateVehicleAsync(VehicleRequest r) => _api.PostAsync<VehicleDetailDto>("api/v1/garage", r);
    public Task<VehicleDetailDto> UpdateVehicleAsync(int id, VehicleRequest r) => _api.PutAsync<VehicleDetailDto>($"api/v1/garage/{id}", r);
    public Task<VehicleDto> UpdateMileageAsync(int id, int km) => _api.PutAsync<VehicleDto>($"api/v1/garage/{id}/mileage", new MileageRequest(km));
    public Task DeleteVehicleAsync(int id) => _api.DeleteAsync($"api/v1/garage/{id}");
    public Task<VehicleDetailDto> AddRecordAsync(int vehicleId, ServiceRecordRequest r) => _api.PostAsync<VehicleDetailDto>($"api/v1/garage/{vehicleId}/records", r);
    public Task<VehicleDetailDto> UpdateRecordAsync(int id, ServiceRecordRequest r) => _api.PutAsync<VehicleDetailDto>($"api/v1/garage/records/{id}", r);
    public Task<VehicleDetailDto> DeleteRecordAsync(int id) => _api.DeleteAsync<VehicleDetailDto>($"api/v1/garage/records/{id}");

    // ================= TƏMİR İZLƏMƏ =================

    public Task<List<RepairTrackDto>> MyRepairsAsync() => _api.GetAsync<List<RepairTrackDto>>("api/v1/reservations/mine");
    public Task<RepairTrackDto> RepairAsync(int id) => _api.GetAsync<RepairTrackDto>($"api/v1/reservations/mine/{id}");
    public Task<RepairTrackDto> TrackAsync(string code) => _api.GetAsync<RepairTrackDto>($"api/v1/reservations/track/{Uri.EscapeDataString(code)}");
    public Task ClaimReservationsAsync(IEnumerable<string> codes) => _api.PostAsync("api/v1/reservations/mine/claim", codes.ToArray());

    // Usta
    public Task<AdminReservationDetailDto> AdminRepairAsync(int id) => _api.GetAsync<AdminReservationDetailDto>($"api/v1/admin/reservations/{id}");
    public Task<ScanResultDto> ScanAsync(string code) => _api.GetAsync<ScanResultDto>($"api/v1/admin/scan?code={Uri.EscapeDataString(code)}");

    public Task<AdminReservationDetailDto> AddStageAsync(int id, string stage, string? note, IReadOnlyList<FileResult> photos) =>
        _api.UploadAsync<AdminReservationDetailDto>($"api/v1/admin/reservations/{id}/stage", () =>
        {
            var form = new MultipartFormDataContent
            {
                { new StringContent(stage), "stage" },
                { new StringContent(note ?? ""), "note" }
            };
            foreach (var p in photos)
            {
                var stream = p.OpenReadAsync().GetAwaiter().GetResult();
                var content = new StreamContent(stream);
                content.Headers.ContentType = new System.Net.Http.Headers.MediaTypeHeaderValue(
                    string.IsNullOrEmpty(p.ContentType) ? "image/jpeg" : p.ContentType);
                form.Add(content, "photos", string.IsNullOrEmpty(Path.GetExtension(p.FileName)) ? p.FileName + ".jpg" : p.FileName);
            }
            return form;
        }, TimeSpan.FromMinutes(5));

    // ================= ZƏMANƏT =================

    public Task<List<WarrantyCardDto>> MyWarrantiesAsync() => _api.GetAsync<List<WarrantyCardDto>>("api/v1/warranty-cards/mine");
    public Task<WarrantyCardDto> WarrantyAsync(string code) => _api.GetAsync<WarrantyCardDto>($"api/v1/warranty-cards/{Uri.EscapeDataString(code)}");
    public Task<WarrantyCardDto> ClaimWarrantyAsync(string code) => _api.PostAsync<WarrantyCardDto>("api/v1/warranty-cards/claim", new ClaimWarrantyRequest(code));
    public string WarrantyPdfUrl(string code) => $"{AppConfig.BaseUrl}/api/v1/warranty-cards/{Uri.EscapeDataString(code)}/pdf";

    // ================= RƏYLƏR =================

    public Task<ReviewPageDto> ReviewsAsync(int? before = null) =>
        _api.GetAsync<ReviewPageDto>("api/v1/reviews" + (before is int b ? $"?before={b}" : ""));
    public Task<List<ReviewDto>> MyReviewsAsync() => _api.GetAsync<List<ReviewDto>>("api/v1/reviews/mine");
    public Task<ReviewDto> CreateReviewAsync(CreateReviewRequest r) => _api.PostAsync<ReviewDto>("api/v1/reviews", r);
    public Task<List<ReviewDto>> AdminReviewsAsync(string status) => _api.GetAsync<List<ReviewDto>>($"api/v1/reviews/admin?status={status}");
    public Task<ReviewDto> ApproveReviewAsync(int id, string? reply) => _api.PostAsync<ReviewDto>($"api/v1/reviews/{id}/approve", new ModerateReviewRequest(reply));
    public Task<ReviewDto> RejectReviewAsync(int id) => _api.PostAsync<ReviewDto>($"api/v1/reviews/{id}/reject", null);
    public Task DeleteReviewAsync(int id) => _api.DeleteAsync($"api/v1/reviews/{id}");

    // ================= ƏLAQƏ =================

    public Task<ContactPageDto> ContactAsync() => _api.GetAsync<ContactPageDto>("api/v1/content/contact");

    // ================= PUSH =================

    public Task RegisterDeviceAsync(string token, string platform) => _api.PostAsync("api/v1/devices", new DeviceRegisterRequest(token, platform));
    public Task UnregisterDeviceAsync(string token, string platform) => _api.PostAsync("api/v1/devices/unregister", new DeviceRegisterRequest(token, platform));

    /// <summary>Faylı (PDF) yükləyib cache-də saxlayır — paylaşmaq / açmaq üçün.</summary>
    public async Task<string> DownloadAsync(string url, string fileName)
    {
        using var http = new HttpClient { Timeout = TimeSpan.FromMinutes(2) };
        http.DefaultRequestHeaders.AcceptLanguage.ParseAdd(Localization.Lang.Current.Code);
        var token = await _api.GetValidAccessTokenAsync();
        if (!string.IsNullOrEmpty(token)) http.DefaultRequestHeaders.Authorization = new("Bearer", token);
        HttpResponseMessage res;
        try { res = await http.GetAsync(url); }
        catch (HttpRequestException) { throw new ApiException(Localization.Lang.T("api_no_connection"), System.Net.HttpStatusCode.ServiceUnavailable); }
        using (res)
        {
            if (!res.IsSuccessStatusCode) throw new ApiException(Localization.Lang.T("api_failed"), res.StatusCode);
            var path = Path.Combine(FileSystem.CacheDirectory, fileName);
            await using var fs = File.Create(path);
            await res.Content.CopyToAsync(fs);
            return path;
        }
    }
}
