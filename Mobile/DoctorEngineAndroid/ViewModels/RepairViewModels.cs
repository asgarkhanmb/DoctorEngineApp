using System.Collections.ObjectModel;
using System.Globalization;
using CommunityToolkit.Mvvm.ComponentModel;
using CommunityToolkit.Mvvm.Input;
using Microsoft.AspNetCore.SignalR.Client;
using DoctorEngineAndroid.Localization;
using DoctorEngineAndroid.Services;
using DoctorEngine.Contracts;

namespace DoctorEngineAndroid.ViewModels;

/// <summary>Mərhələ göstəricisindəki bir addım (Qəbul → Diaqnostika → Təmirdə → Hazırdır).</summary>
public class StageStep
{
    public StageStep(string key, int index, int current)
    {
        Key = key;
        Done = index <= current;
        IsCurrent = index == current;
        IsLast = index == RepairStageKeys.All.Length - 1;
    }
    public string Key { get; }
    public string Label => Lang.T("stage_" + Key);
    public bool Done { get; }
    public bool IsCurrent { get; }
    public bool IsLast { get; }
    public bool LineDone => Done && !IsCurrent;
    public string Icon => Key switch
    {
        "Received" => Done ? "ic_check_w.png" : "ic_check_g.png",
        "Diagnostics" => Done ? "ic_search_w.png" : "ic_search_g.png",
        "InRepair" => Done ? "ic_spark_w.png" : "ic_spark_g.png",
        _ => Done ? "ic_star_w.png" : "ic_star_g.png"
    };
}

public static class RepairStageKeys
{
    public static readonly string[] All = ["Received", "Diagnostics", "InRepair", "Ready"];
    public static int IndexOf(string? stage) => stage == null ? -1 : Array.IndexOf(All, stage);
}

/// <summary>Tarixçədəki bir mərhələ qeydi (qeyd + şəkillər).</summary>
public class StageEntry
{
    public StageEntry(RepairStageDto dto)
    {
        Dto = dto;
        Photos = dto.Photos.Select(p => AppConfig.Absolute(p)!).ToList();
    }
    public RepairStageDto Dto { get; }
    public string Label => Lang.T("stage_" + Dto.Stage);
    public string When => DateTime.TryParse(Dto.CreatedAt, CultureInfo.InvariantCulture, DateTimeStyles.None, out var d) ? d.ToString("dd.MM.yyyy · HH:mm") : Dto.CreatedAt;
    public string? Note => Dto.Note;
    public bool HasNote => !string.IsNullOrWhiteSpace(Dto.Note);
    public IReadOnlyList<string> Photos { get; }
    public bool HasPhotos => Photos.Count > 0;
}

/// <summary>Təmir kartı (siyahıda və təfərrüat səhifəsində).</summary>
public class RepairCard
{
    public RepairCard(RepairTrackDto dto)
    {
        Dto = dto;
        var current = RepairStageKeys.IndexOf(dto.Stage);
        Steps = RepairStageKeys.All.Select((k, i) => new StageStep(k, i, current)).ToList();
        History = dto.Stages.Reverse().Select(s => new StageEntry(s)).ToList();   // ən yenisi yuxarıda
    }

    public RepairTrackDto Dto { get; }
    public IReadOnlyList<StageStep> Steps { get; }
    public IReadOnlyList<StageEntry> History { get; }
    public bool HasHistory => History.Count > 0;

    public string Service => Dto.Service;
    public string When => $"{Dto.Date} · {Dto.Time}";
    public string? Vehicle => Dto.VehicleName;
    public bool HasVehicle => !string.IsNullOrEmpty(Dto.VehicleName);
    public bool IsRejected => Dto.Status == "Rejected";
    public bool HasStage => Dto.Stage != null;
    public bool ShowSteps => !IsRejected;
    /// <summary>Başlıqdakı nişan: mərhələ başlayıbsa — mərhələ, yoxsa rezervasiya statusu.</summary>
    public string Badge => Dto.Stage != null ? Lang.T("stage_" + Dto.Stage) : Lang.T("status_" + Dto.Status.ToLowerInvariant());
    public Color BadgeColor => Dto.Stage == "Ready" ? Color.FromArgb("#15803D")
        : Dto.Stage != null ? Color.FromArgb("#1D4ED8")
        : Dto.Status switch { "Confirmed" => Color.FromArgb("#15803D"), "Rejected" => Color.FromArgb("#B00F1D"), _ => Color.FromArgb("#B45309") };
    public Color BadgeBg => Dto.Stage == "Ready" ? Color.FromArgb("#E9F8EF")
        : Dto.Stage != null ? Color.FromArgb("#E8EFFE")
        : Dto.Status switch { "Confirmed" => Color.FromArgb("#E9F8EF"), "Rejected" => Color.FromArgb("#FDECEE"), _ => Color.FromArgb("#FFF6E5") };
    public string? Reason => Dto.Reason;
    public bool HasReason => !string.IsNullOrEmpty(Dto.Reason);
    public bool CanReview => Dto.CanReview;
    public bool Reviewed => Dto.ReviewRating != null;
    public string ReviewStars => new string('★', Dto.ReviewRating ?? 0) + new string('☆', 5 - (Dto.ReviewRating ?? 0));

    public DateTime Start => DateTime.TryParse(Dto.Start, CultureInfo.InvariantCulture, DateTimeStyles.None, out var d) ? d : DateTime.Now;
    /// <summary>Gələcək və rədd edilməmiş — təqvimə əlavə etmək mənalıdır.</summary>
    public bool IsUpcoming => !IsRejected && Start > DateTime.UtcNow.AddHours(4) && Dto.Stage == null;
}

/// <summary>Təmirlərim: daxil olubsa — hesabdakı rezervasiyalar; yoxsa cihazda saxlanmış izləmə kodları ilə.</summary>
public partial class RepairsViewModel : BaseViewModel
{
    private readonly CareClient _care;
    private readonly AuthService _auth;
    private readonly BookingService _booking;

    public ObservableCollection<RepairCard> Items { get; } = new();
    [ObservableProperty] private bool isRefreshing;
    [ObservableProperty] private bool isEmpty;

    public RepairsViewModel(CareClient care, AuthService auth, BookingService booking)
    {
        _care = care;
        _auth = auth;
        _booking = booking;
    }

    protected override void OnLanguageChanged() => _ = LoadAsync();

    [RelayCommand]
    public async Task LoadAsync()
    {
        await RunAsync(async () =>
        {
            var list = new List<RepairTrackDto>();
            if (_auth.IsLoggedIn) list.AddRange(await _care.MyRepairsAsync());
            // Girişsiz edilmiş (cihazdakı kodlar) — hesabda olmayanlar
            foreach (var code in _booking.Codes.Where(c => list.All(r => r.Code != c)).Take(10))
            {
                try { list.Add(await _care.TrackAsync(code)); }
                catch (ApiException) { /* silinib */ }
            }
            Items.SyncWith(list.OrderByDescending(r => r.Start).Select(r => new RepairCard(r)));
            IsEmpty = Items.Count == 0;
        });
        IsRefreshing = false;
    }

    [RelayCommand]
    private Task Open(RepairCard card) => Shell.Current.GoToAsync($"repair?id={card.Dto.Id}&code={card.Dto.Code}");

    [RelayCommand] private Task Book() => Shell.Current.GoToAsync("booking");
    [RelayCommand] private Task Scan() => AppNavigator.ScanAndOpenAsync();
}

/// <summary>Təmirin canlı izlənməsi: mərhələlər, ustanın şəkilləri, təqvim, yol, zəng, rəy.</summary>
public partial class RepairViewModel : BaseViewModel, IQueryAttributable
{
    private readonly CareClient _care;
    private readonly AuthService _auth;
    private readonly ContentService _content;
    private int? _id;
    private string? _code;
    private Microsoft.AspNetCore.SignalR.Client.HubConnection? _hub;

    [ObservableProperty] [NotifyPropertyChangedFor(nameof(HasCard))] private RepairCard? card;
    [ObservableProperty] private bool isRefreshing;
    public bool HasCard => Card != null;

    public RepairViewModel(CareClient care, AuthService auth, ContentService content)
    {
        _care = care;
        _auth = auth;
        _content = content;
    }

    public void ApplyQueryAttributes(IDictionary<string, object> query)
    {
        if (query.TryGetValue("id", out var v) && int.TryParse(v?.ToString(), out var id)) _id = id;
        if (query.TryGetValue("code", out var c) && c is string s && s.Length > 0) _code = s;
    }

    protected override void OnLanguageChanged() => _ = LoadAsync();

    [RelayCommand]
    public async Task LoadAsync()
    {
        await RunAsync(async () =>
        {
            var dto = _id is int id && _auth.IsLoggedIn
                ? await TryMine(id) ?? (_code != null ? await _care.TrackAsync(_code) : null)
                : _code != null ? await _care.TrackAsync(_code) : null;
            if (dto == null) throw new ApiException(Lang.T("api_not_found"), System.Net.HttpStatusCode.NotFound);
            _code = dto.Code;
            Card = new RepairCard(dto);
        });
        IsRefreshing = false;
        await ConnectLiveAsync();
    }

    private async Task<RepairTrackDto?> TryMine(int id)
    {
        try { return await _care.RepairAsync(id); }
        catch (ApiException ex) when (ex.Status == System.Net.HttpStatusCode.NotFound) { return null; }
    }

    /// <summary>Canlı: usta mərhələni dəyişən kimi səhifə yenilənir (SignalR /reservationHub, Track(kod)).</summary>
    private async Task ConnectLiveAsync()
    {
        if (_hub != null || string.IsNullOrEmpty(_code)) return;
        try
        {
            _hub = new Microsoft.AspNetCore.SignalR.Client.HubConnectionBuilder()
                .WithUrl(AppConfig.BaseUrl + "/reservationHub")
                .WithAutomaticReconnect()
                .Build();
            _hub.On<object>("StageChanged", _ => MainThread.BeginInvokeOnMainThread(() => _ = ReloadQuietAsync()));
            _hub.On<object>("StatusChanged", _ => MainThread.BeginInvokeOnMainThread(() => _ = ReloadQuietAsync()));
            await _hub.StartAsync();
            await _hub.InvokeAsync("Track", new[] { _code });
        }
        catch (Exception ex) { CrashLog.Write(ex, "Repair.Live"); }
    }

    private async Task ReloadQuietAsync()
    {
        try
        {
            var dto = _id is int id && _auth.IsLoggedIn ? await TryMine(id) : null;
            dto ??= await _care.TrackAsync(_code!);
            Card = new RepairCard(dto);
        }
        catch { }
    }

    public async Task DisconnectAsync()
    {
        if (_hub == null) return;
        try { await _hub.DisposeAsync(); } catch { }
        _hub = null;
    }

    [RelayCommand]
    private async Task AddToCalendar()
    {
        if (Card == null) return;
        var home = await SafeHome();
        await CalendarHelper.AddAsync($"DoctorEngine — {Card.Service}", Card.Start, TimeSpan.FromMinutes(60),
            home?.Contact?.Address ?? home?.Map?.Address, Lang.T("cal_notes", Card.Dto.Code));
    }

    [RelayCommand]
    private async Task Directions()
    {
        var home = await SafeHome();
        await Services.Directions.NavigateAsync(home?.Map?.Address ?? home?.Contact?.Address, home?.Map?.MapUrl);
    }

    [RelayCommand]
    private async Task Call()
    {
        var home = await SafeHome();
        await Services.Directions.CallAsync(home?.Contact?.Phone);
    }

    [RelayCommand]
    private async Task WhatsApp()
    {
        var home = await SafeHome();
        await Services.Directions.WhatsAppAsync(home?.WhatsApp?.PhoneNumber ?? home?.Contact?.WhatsApp,
            Card == null ? null : Lang.T("repair_wa_text", Card.Service, Card.When));
    }

    [RelayCommand]
    private Task Review() => Card == null ? Task.CompletedTask : Shell.Current.GoToAsync($"review-new?reservation={Card.Dto.Id}");

    [RelayCommand]
    private async Task OpenPhoto(string url)
    {
        if (string.IsNullOrEmpty(url)) return;
        await Shell.Current.GoToAsync("photo", new Dictionary<string, object> { ["url"] = url });
    }

    [RelayCommand]
    private async Task Share()
    {
        if (Card == null) return;
        await Microsoft.Maui.ApplicationModel.DataTransfer.Share.Default.RequestAsync(new Microsoft.Maui.ApplicationModel.DataTransfer.ShareTextRequest
        {
            Title = Card.Service,
            Uri = $"{AppConfig.SiteUrl}/track/?c={Card.Dto.Code}"
        });
    }

    private async Task<HomeDto?> SafeHome()
    {
        try { return await _content.GetHomeAsync(); } catch { return null; }
    }
}

/// <summary>Usta: təmir mərhələsini dəyiş, qeyd və şəkil əlavə et (müştəriyə bildiriş gedir).</summary>
public partial class AdminRepairViewModel : BaseViewModel, IQueryAttributable
{
    private readonly CareClient _care;
    private int _id;

    [ObservableProperty] [NotifyPropertyChangedFor(nameof(HasDetail))] private AdminReservationDetailDto? detail;
    [ObservableProperty] private string note = "";
    [ObservableProperty] private string selectedStage = "Received";
    [ObservableProperty] private bool isRefreshing;
    public ObservableCollection<FileResult> Photos { get; } = new();
    public ObservableCollection<StageEntry> History { get; } = new();
    public IReadOnlyList<FilterOption> StageOptions { get; } = RepairStageKeys.All.Select(k => new FilterOption(k, "stage_" + k)).ToList();
    public IReadOnlyList<StageStep> Steps => RepairStageKeys.All.Select((k, i) => new StageStep(k, i, RepairStageKeys.IndexOf(Detail?.Stage))).ToList();
    public bool HasDetail => Detail != null;
    public string PhotosText => Photos.Count == 0 ? Lang.T("adm_repair_no_photos") : Lang.T("adm_repair_photos_n", Photos.Count);
    public string Customer => Detail == null ? "" : $"{Detail.Reservation.FullName} · {Detail.Reservation.Phone}";
    public string ServiceLine => Detail == null ? "" : $"{Detail.Reservation.ServiceName} · {Detail.Reservation.DateTime:dd.MM.yyyy HH:mm}";
    public bool HasUser => !string.IsNullOrEmpty(Detail?.UserName);
    public string NotifyHint => HasUser ? Lang.T("adm_repair_notify", Detail!.UserName!) : Lang.T("adm_repair_no_user");

    public AdminRepairViewModel(CareClient care)
    {
        _care = care;
        Photos.CollectionChanged += (_, _) => OnPropertyChanged(nameof(PhotosText));
    }

    public void ApplyQueryAttributes(IDictionary<string, object> query)
    {
        if (query.TryGetValue("id", out var v) && int.TryParse(v?.ToString(), out var id)) _id = id;
    }

    partial void OnDetailChanged(AdminReservationDetailDto? value)
    {
        OnPropertyChanged(nameof(Steps));
        OnPropertyChanged(nameof(Customer));
        OnPropertyChanged(nameof(ServiceLine));
        OnPropertyChanged(nameof(HasUser));
        OnPropertyChanged(nameof(NotifyHint));
        History.SyncWith((value?.Stages ?? []).Reverse().Select(s => new StageEntry(s)));
        // Növbəti mərhələ avtomatik seçilsin
        var next = Math.Min(RepairStageKeys.IndexOf(value?.Stage) + 1, RepairStageKeys.All.Length - 1);
        Choose(StageOptions[Math.Max(0, next)]);
    }

    [RelayCommand]
    public async Task LoadAsync()
    {
        await RunAsync(async () => Detail = await _care.AdminRepairAsync(_id));
        IsRefreshing = false;
    }

    [RelayCommand]
    private void Choose(FilterOption option)
    {
        foreach (var o in StageOptions) o.IsSelected = o == option;
        SelectedStage = option.Key;
    }

    [RelayCommand]
    private async Task AddPhoto()
    {
        string take = Lang.T("pe_photo_take"), pick = Lang.T("pe_photo_pick");
        var options = MediaPicker.Default.IsCaptureSupported ? new[] { take, pick } : new[] { pick };
        var choice = await Shell.Current.DisplayActionSheetAsync(Lang.T("adm_repair_add_photo"), Lang.T("common_cancel"), null, options);
        try
        {
            if (choice == take)
            {
                var p = await MediaPicker.Default.CapturePhotoAsync();
                if (p != null) Photos.Add(p);
            }
            else if (choice == pick)
            {
                var list = await MediaPicker.Default.PickPhotosAsync(new MediaPickerOptions { SelectionLimit = 8 - Photos.Count });
                foreach (var p in list ?? []) if (Photos.Count < 8) Photos.Add(p);
            }
        }
        catch (Exception ex) { CrashLog.Write(ex, "AdminRepair.Photo"); }
    }

    [RelayCommand] private void ClearPhotos() => Photos.SyncWith([]);

    [RelayCommand]
    private Task Submit() => RunAsync(async () =>
    {
        Detail = await _care.AddStageAsync(_id, SelectedStage, string.IsNullOrWhiteSpace(Note) ? null : Note.Trim(), Photos.ToList());
        Note = "";
        Photos.SyncWith([]);
        await Alert(Lang.T("pe_done"), Lang.T("adm_repair_saved", Lang.T("stage_" + Detail!.Stage)));
    }, showAlert: true);

    [RelayCommand] private Task Call() => Services.Directions.CallAsync(Detail?.Reservation.Phone);
    [RelayCommand] private Task WhatsApp() => Services.Directions.WhatsAppAsync(Detail?.Reservation.WhatsApp ?? Detail?.Reservation.Phone);

    [RelayCommand]
    private async Task OpenPhoto(string url)
    {
        if (!string.IsNullOrEmpty(url)) await Shell.Current.GoToAsync("photo", new Dictionary<string, object> { ["url"] = url });
    }
}
