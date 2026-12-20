using System.Collections.ObjectModel;
using System.Globalization;
using CommunityToolkit.Mvvm.ComponentModel;
using CommunityToolkit.Mvvm.Input;
using DoctorEngineAndroid.Localization;
using DoctorEngineAndroid.Services;
using DoctorEngine.Contracts;

namespace DoctorEngineAndroid.ViewModels;

/// <summary>Maşın kartı (qaraj siyahısı və maşın səhifəsi).</summary>
public class VehicleCard
{
    public VehicleCard(VehicleDto dto) => Dto = dto;

    public VehicleDto Dto { get; }
    public int Id => Dto.Id;
    public string Title => $"{Dto.Make} {Dto.Model}";
    public string Subtitle => string.Join(" · ", new[] { Dto.Year.ToString(CultureInfo.InvariantCulture), Dto.Plate }.Where(s => !string.IsNullOrEmpty(s)));
    public string MileageText => Lang.T("garage_km", Km(Dto.Mileage));
    public bool HasVin => !string.IsNullOrEmpty(Dto.Vin);
    public string VinText => "VIN " + Dto.Vin;
    public string Initial => string.IsNullOrEmpty(Dto.Make) ? "?" : Dto.Make[..1].ToUpperInvariant();

    public bool IsDue => Dto.DueState == "due";
    public bool IsSoon => Dto.DueState == "soon";
    public bool HasAlert => IsDue || IsSoon;
    public Color AlertColor => IsDue ? Color.FromArgb("#B00F1D") : Color.FromArgb("#B45309");
    public Color AlertBg => IsDue ? Color.FromArgb("#FDECEE") : Color.FromArgb("#FFF6E5");

    /// <summary>"Yağ dəyişmə vaxtı keçib" / "Baxıma 10 gün qalıb" və s.</summary>
    public string AlertText => Dto.DueKind == "service"
        ? Lang.T(IsDue ? "garage_service_due" : "garage_service_soon")
        : Lang.T(IsDue ? "garage_oil_due" : "garage_oil_soon");

    public string NextOilText => Dto.NextOilDate == null && Dto.NextOilKm == null
        ? Lang.T("garage_next_unknown")
        : string.Join(" / ", new[] { Day(Dto.NextOilDate), Dto.NextOilKm is int km ? Lang.T("garage_km", Km(km)) : null }.Where(s => s != null));
    public string NextServiceText => Dto.NextServiceDate == null ? Lang.T("garage_next_unknown") : Day(Dto.NextServiceDate)!;

    /// <summary>Yağ dəyişməyə qalan km (mənfi — keçib), irəliləmə çubuğu üçün 0..1.</summary>
    public double OilProgress
    {
        get
        {
            if (Dto.NextOilKm is not int next || Dto.OilIntervalKm <= 0) return 0;
            var start = next - Dto.OilIntervalKm;
            return Math.Clamp((Dto.Mileage - start) / (double)Dto.OilIntervalKm, 0, 1);
        }
    }
    public bool HasOilProgress => Dto.NextOilKm != null && Dto.Mileage > 0;

    public static string Km(int km) => km.ToString("N0", CultureInfo.InvariantCulture).Replace(",", " ");
    public static string? Day(string? iso) =>
        DateTime.TryParseExact(iso, "yyyy-MM-dd", CultureInfo.InvariantCulture, DateTimeStyles.None, out var d) ? d.ToString("dd.MM.yyyy") : iso;
}

/// <summary>"Mənim avtomobilim" — maşınların siyahısı.</summary>
public partial class GarageViewModel : BaseViewModel
{
    private readonly CareClient _care;
    private readonly AuthService _auth;

    public ObservableCollection<VehicleCard> Items { get; } = new();
    [ObservableProperty] private bool isRefreshing;
    [ObservableProperty] private bool isEmpty;
    public bool IsLoggedIn => _auth.IsLoggedIn;

    public GarageViewModel(CareClient care, AuthService auth)
    {
        _care = care;
        _auth = auth;
    }

    protected override void OnLanguageChanged() => Items.Rebind();

    [RelayCommand]
    public async Task LoadAsync()
    {
        OnPropertyChanged(nameof(IsLoggedIn));
        if (!_auth.IsLoggedIn) { IsRefreshing = false; return; }
        await RunAsync(async () =>
        {
            var list = await _care.VehiclesAsync();
            Items.SyncWith(list.Select(v => new VehicleCard(v)));
            IsEmpty = Items.Count == 0;
        });
        IsRefreshing = false;
    }

    [RelayCommand] private Task Add() => Shell.Current.GoToAsync("vehicle-edit");
    [RelayCommand] private Task Open(VehicleCard card) => Shell.Current.GoToAsync($"vehicle?id={card.Id}");
    [RelayCommand] private Task Login() => Shell.Current.GoToAsync("//profile");
}

public class ServiceRecordItem
{
    public ServiceRecordItem(ServiceRecordDto dto) => Dto = dto;
    public ServiceRecordDto Dto { get; }
    public string Title => Dto.Title;
    public string KindText => Lang.T("record_kind_" + Dto.Kind);
    public string Icon => Dto.Kind switch
    {
        "oil" => "ic_clock_w.png",
        "service" => "ic_shield_w.png",
        "repair" => "ic_spark_w.png",
        _ => "ic_check_w.png"
    };
    public string Meta => string.Join(" · ", new[]
    {
        VehicleCard.Day(Dto.Date),
        Dto.Mileage is int km ? Lang.T("garage_km", VehicleCard.Km(km)) : null,
        Dto.Cost is decimal c ? c.ToString("0.##", CultureInfo.InvariantCulture) + " ₼" : null
    }.Where(s => !string.IsNullOrEmpty(s)));
    public bool HasNotes => !string.IsNullOrWhiteSpace(Dto.Notes);
    public bool FromDoctorEngine => Dto.ReservationId != null;
}

/// <summary>Maşın səhifəsi: göstəricilər, yürüşü yeniləmə, servis tarixçəsi.</summary>
public partial class VehicleViewModel : BaseViewModel, IQueryAttributable
{
    private readonly CareClient _care;
    private int _id;

    [ObservableProperty] [NotifyPropertyChangedFor(nameof(HasCard))] private VehicleCard? card;
    public ObservableCollection<ServiceRecordItem> Records { get; } = new();
    [ObservableProperty] private bool isRefreshing;
    public bool HasCard => Card != null;
    public bool NoRecords => Records.Count == 0 && Card != null;

    public VehicleViewModel(CareClient care)
    {
        _care = care;
        Records.CollectionChanged += (_, _) => OnPropertyChanged(nameof(NoRecords));
    }

    public void ApplyQueryAttributes(IDictionary<string, object> query)
    {
        if (query.TryGetValue("id", out var v) && int.TryParse(v?.ToString(), out var id)) _id = id;
    }

    protected override void OnLanguageChanged()
    {
        if (Card != null) Card = new VehicleCard(Card.Dto);
        Records.Rebind();
    }

    [RelayCommand]
    public async Task LoadAsync()
    {
        if (_id <= 0) return;
        await RunAsync(async () => Apply(await _care.VehicleAsync(_id)));
        IsRefreshing = false;
    }

    private void Apply(VehicleDetailDto d)
    {
        Card = new VehicleCard(d.Vehicle);
        Records.SyncWith(d.Records.Select(r => new ServiceRecordItem(r)));
        OnPropertyChanged(nameof(NoRecords));
    }

    [RelayCommand]
    private async Task UpdateMileage()
    {
        if (Card == null) return;
        var text = await Shell.Current.DisplayPromptAsync(Lang.T("garage_mileage"), Lang.T("garage_mileage_prompt"),
            Lang.T("common_save"), Lang.T("common_cancel"), initialValue: Card.Dto.Mileage.ToString(CultureInfo.InvariantCulture),
            maxLength: 8, keyboard: Keyboard.Numeric);
        if (text == null) return;
        if (!int.TryParse(text.Replace(" ", ""), out var km) || km < 0) { await Alert(Lang.T("common_error"), Lang.T("garage_err_mileage")); return; }
        await RunAsync(async () =>
        {
            await _care.UpdateMileageAsync(_id, km);
            Apply(await _care.VehicleAsync(_id));
        }, showAlert: true);
    }

    [RelayCommand] private Task Edit() => Shell.Current.GoToAsync($"vehicle-edit?id={_id}");
    [RelayCommand] private Task AddRecord() => Shell.Current.GoToAsync($"service-record?vehicle={_id}");
    [RelayCommand] private Task Book() => Shell.Current.GoToAsync($"booking?vehicle={_id}");

    [RelayCommand]
    private async Task OpenRecord(ServiceRecordItem item)
    {
        // DoctorEngine təmiri — təmir səhifəsi; öz qeydi — redaktə / sil
        if (item.Dto.ReservationId is int rid) { await Shell.Current.GoToAsync($"repair?id={rid}"); return; }
        var edit = Lang.T("common_edit");
        var delete = Lang.T("chat_delete_btn");
        var choice = await Shell.Current.DisplayActionSheetAsync(item.Title, Lang.T("common_cancel"), delete, edit);
        if (choice == edit)
            await Shell.Current.GoToAsync($"service-record?vehicle={_id}&record={item.Dto.Id}", new Dictionary<string, object> { ["dto"] = item.Dto });
        else if (choice == delete && await Confirm(Lang.T("record_delete_title"), item.Title, delete))
            await RunAsync(async () => Apply(await _care.DeleteRecordAsync(item.Dto.Id)), showAlert: true);
    }
}

/// <summary>Maşın əlavə et / redaktə et.</summary>
public partial class VehicleEditViewModel : BaseViewModel, IQueryAttributable
{
    private readonly CareClient _care;
    private int? _id;

    /// <summary>Azərbaycanda geniş yayılmış markalar (siyahıda yoxdursa əl ilə yazılır).</summary>
    public IReadOnlyList<string> Makes { get; } =
    [
        "Toyota", "Mercedes-Benz", "BMW", "Hyundai", "Kia", "Lexus", "Chevrolet", "Nissan", "Volkswagen", "Audi",
        "Ford", "Honda", "Mitsubishi", "Land Rover", "Porsche", "Opel", "Mazda", "Subaru", "Renault", "Peugeot",
        "Skoda", "LADA (VAZ)", "Chery", "Haval", "BYD", "Jeep", "Infiniti", "Volvo", "Tesla"
    ];

    [ObservableProperty] private string make = "";
    [ObservableProperty] private string model = "";
    [ObservableProperty] private string year = DateTime.Now.Year.ToString(CultureInfo.InvariantCulture);
    [ObservableProperty] private string vin = "";
    [ObservableProperty] private string plate = "";
    [ObservableProperty] private string mileage = "";
    [ObservableProperty] private string oilIntervalKm = "10000";
    [ObservableProperty] private string oilIntervalMonths = "12";
    [ObservableProperty] private string serviceIntervalMonths = "12";
    [ObservableProperty] private bool isNew = true;

    public string PageTitle => Lang.T(IsNew ? "garage_add" : "garage_edit");

    public VehicleEditViewModel(CareClient care) => _care = care;

    partial void OnIsNewChanged(bool value) => OnPropertyChanged(nameof(PageTitle));

    public void ApplyQueryAttributes(IDictionary<string, object> query)
    {
        if (query.TryGetValue("id", out var v) && int.TryParse(v?.ToString(), out var id) && id > 0)
        {
            _id = id;
            IsNew = false;
            _ = LoadAsync(id);
        }
    }

    private Task LoadAsync(int id) => RunAsync(async () =>
    {
        var v = (await _care.VehicleAsync(id)).Vehicle;
        Make = v.Make; Model = v.Model; Year = v.Year.ToString(CultureInfo.InvariantCulture);
        Vin = v.Vin ?? ""; Plate = v.Plate ?? ""; Mileage = v.Mileage.ToString(CultureInfo.InvariantCulture);
        OilIntervalKm = v.OilIntervalKm.ToString(CultureInfo.InvariantCulture);
        OilIntervalMonths = v.OilIntervalMonths.ToString(CultureInfo.InvariantCulture);
        ServiceIntervalMonths = v.ServiceIntervalMonths.ToString(CultureInfo.InvariantCulture);
    });

    [RelayCommand]
    private async Task PickMake()
    {
        var choice = await Shell.Current.DisplayActionSheetAsync(Lang.T("garage_make"), Lang.T("common_cancel"), null, Makes.ToArray());
        if (choice != null && choice != Lang.T("common_cancel")) Make = choice;
    }

    [RelayCommand]
    private async Task ScanVin()
    {
        // VIN maşının şüşəsində / texpasportda çox vaxt barkod kimi olur — skan et, olmasa əl ilə
        var text = await QrScanner.ScanAsync();
        if (string.IsNullOrWhiteSpace(text)) return;
        var v = new string(text.ToUpperInvariant().Where(char.IsLetterOrDigit).ToArray());
        if (v.Length >= 17) Vin = v[^17..];
    }

    [RelayCommand]
    private Task Save() => RunAsync(async () =>
    {
        static int? N(string s) => int.TryParse(s.Replace(" ", ""), NumberStyles.Integer, CultureInfo.InvariantCulture, out var n) ? n : null;
        if (string.IsNullOrWhiteSpace(Make) || string.IsNullOrWhiteSpace(Model))
            throw new ApiException(Lang.T("garage_err_make"), System.Net.HttpStatusCode.BadRequest);
        if (N(Year) is not int y) throw new ApiException(Lang.T("garage_err_year"), System.Net.HttpStatusCode.BadRequest);

        var request = new VehicleRequest(Make.Trim(), Model.Trim(), y, Vin, Plate, N(Mileage) ?? 0,
            N(OilIntervalKm), N(OilIntervalMonths), N(ServiceIntervalMonths));
        var saved = _id is int id ? await _care.UpdateVehicleAsync(id, request) : await _care.CreateVehicleAsync(request);
        if (_id == null)
            await Shell.Current.GoToAsync($"../vehicle?id={saved.Vehicle.Id}");   // yeni maşın — birbaşa onun səhifəsi
        else
            await Shell.Current.GoToAsync("..");
    }, showAlert: true);

    [RelayCommand]
    private async Task Delete()
    {
        if (_id is not int id) return;
        if (!await Confirm(Lang.T("garage_delete_title"), Lang.T("garage_delete_text", $"{Make} {Model}"), Lang.T("chat_delete_btn"))) return;
        await RunAsync(async () =>
        {
            await _care.DeleteVehicleAsync(id);
            await Shell.Current.GoToAsync("../..");   // redaktə → maşın → qaraj
        }, showAlert: true);
    }
}

/// <summary>Servis qeydi əlavə et / redaktə et (yağ dəyişmə, baxım, təmir...).</summary>
public partial class ServiceRecordViewModel : BaseViewModel, IQueryAttributable
{
    private readonly CareClient _care;
    private int _vehicleId;
    private int? _recordId;

    public IReadOnlyList<FilterOption> Kinds { get; } =
    [
        new FilterOption("oil", "record_kind_oil"),
        new FilterOption("service", "record_kind_service"),
        new FilterOption("repair", "record_kind_repair"),
        new FilterOption("tires", "record_kind_tires"),
        new FilterOption("other", "record_kind_other"),
    ];

    [ObservableProperty] private string kind = "oil";
    [ObservableProperty] private string title = "";
    [ObservableProperty] private string notes = "";
    [ObservableProperty] private DateTime date = DateTime.Today;
    [ObservableProperty] private string mileage = "";
    [ObservableProperty] private string cost = "";
    public DateTime MaxDate => DateTime.Today;
    public string PageTitle => Lang.T(_recordId == null ? "record_add" : "record_edit");

    public ServiceRecordViewModel(CareClient care)
    {
        _care = care;
        SelectKind(Kinds[0]);
    }

    public void ApplyQueryAttributes(IDictionary<string, object> query)
    {
        if (query.TryGetValue("vehicle", out var v) && int.TryParse(v?.ToString(), out var vid)) _vehicleId = vid;
        if (query.TryGetValue("dto", out var d) && d is ServiceRecordDto r)
        {
            _recordId = r.Id;
            SelectKind(Kinds.First(k => k.Key == r.Kind));
            Title = r.Title;
            Notes = r.Notes ?? "";
            Date = DateTime.TryParseExact(r.Date, "yyyy-MM-dd", CultureInfo.InvariantCulture, DateTimeStyles.None, out var dt) ? dt : DateTime.Today;
            Mileage = r.Mileage?.ToString(CultureInfo.InvariantCulture) ?? "";
            Cost = r.Cost?.ToString("0.##", CultureInfo.InvariantCulture) ?? "";
            OnPropertyChanged(nameof(PageTitle));
        }
    }

    [RelayCommand]
    private void SelectKind(FilterOption option)
    {
        var previousDefault = Lang.T("record_kind_" + Kind);
        foreach (var k in Kinds) k.IsSelected = k == option;
        Kind = option.Key;
        // Başlıq boşdursa və ya əvvəlki növün adıdırsa — yeni növün adı
        if (string.IsNullOrWhiteSpace(Title) || Title == previousDefault) Title = Lang.T("record_kind_" + Kind);
    }

    [RelayCommand]
    private Task Save() => RunAsync(async () =>
    {
        int? km = int.TryParse(Mileage.Replace(" ", ""), out var m) ? m : null;
        decimal? price = decimal.TryParse(Cost.Replace(',', '.'), NumberStyles.Number, CultureInfo.InvariantCulture, out var c) ? c : null;
        if (string.IsNullOrWhiteSpace(Title)) throw new ApiException(Lang.T("record_err_title"), System.Net.HttpStatusCode.BadRequest);
        var request = new ServiceRecordRequest(Kind, Title.Trim(), string.IsNullOrWhiteSpace(Notes) ? null : Notes.Trim(),
            Date.ToString("yyyy-MM-dd", CultureInfo.InvariantCulture), km, price);
        if (_recordId is int id) await _care.UpdateRecordAsync(id, request);
        else await _care.AddRecordAsync(_vehicleId, request);
        await Shell.Current.GoToAsync("..");
    }, showAlert: true);
}
