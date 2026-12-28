<?php

declare(strict_types=1);

/**
 * Pollen Forecast (CH/DE/AT/FR/ES/…) – pollen load per allergen and allergy risk for today and the next three days
 * from the official data interface of the Austrian Pollen Information Service (www.polleninformation.at).
 * Needs a personal API key (free for non-commercial use, request on polleninformation.at).
 * The instance itself is a tile (HTML SDK); optionally a compact status tile (HTML box) and one variable per allergen.
 */
class PollenForecast extends IPSModule
{
    private const API_URL = 'https://www.polleninformation.at/api/forecast/public';
    private const LOCATION_CONTROL = '{45E97A63-F870-408A-B259-2933F7EABF74}';
    private const STATUS_NO_KEY = 201;
    private const STATUS_NO_LOCATION = 202;
    private const STATUS_INVALID_KEY = 203;
    private const STATUS_CONNECTION = 204;
    private const COUNTRIES = ['AT' => 'Austria', 'CH' => 'Switzerland', 'DE' => 'Germany', 'ES' => 'Spain', 'FR' => 'France', 'GB' => 'United Kingdom',
        'IT'                        => 'Italy', 'LV' => 'Latvia', 'LT' => 'Lithuania', 'PL' => 'Poland', 'SE' => 'Sweden', 'TR' => 'Turkey', 'UA' => 'Ukraine'];
    private const LEVEL_COLORS = ['#8a96a3', '#7bc96f', '#f1c40f', '#e67e22', '#e74c3c'];
    private const CATEGORY_COLORS = ['tree' => '#6fbf73', 'conifer' => '#3fa7a0', 'grass' => '#e3c84a', 'herb' => '#e08a4a', 'spore' => '#a78bdb'];
    // name part (Latin first, then German) => [icon category, typical season from month, to month, main flowering from month, to month] (Central Europe)
    private const ALLERGENS = [
        'corylus'  => ['tree', 1, 3, 2, 2], 'alnus' => ['tree', 2, 4, 2, 3], 'cupress' => ['conifer', 2, 4, 3, 3], 'taxus' => ['conifer', 2, 4, 3, 3],
        'populus'  => ['tree', 3, 4, 3, 3], 'salix' => ['tree', 3, 4, 4, 4], 'fraxinus' => ['tree', 3, 5, 4, 4], 'carpinus' => ['tree', 4, 5, 4, 4],
        'betula'   => ['tree', 3, 5, 4, 4], 'platanus' => ['tree', 4, 5, 4, 4], 'quercus' => ['tree', 4, 5, 5, 5], 'fagus' => ['tree', 4, 5, 5, 5],
        'pinus'    => ['conifer', 5, 6, 5, 5], 'pinaceae' => ['conifer', 5, 6, 5, 5], 'olea' => ['tree', 5, 6, 5, 5], 'juglans' => ['tree', 5, 6, 5, 5],
        'tilia'    => ['tree', 6, 7, 6, 6], 'castanea' => ['tree', 6, 7, 6, 6], 'ailanthus' => ['tree', 6, 7, 6, 6],
        'poaceae'  => ['grass', 5, 8, 5, 6], 'secale' => ['grass', 5, 6, 5, 5], 'plantago' => ['herb', 5, 8, 6, 7], 'rumex' => ['herb', 5, 7, 5, 6],
        'urtica'   => ['herb', 6, 9, 7, 8], 'artemisia' => ['herb', 7, 9, 8, 8], 'ambrosia' => ['herb', 8, 10, 8, 9], 'chenopod' => ['herb', 7, 9, 8, 8],
        'amaranth' => ['herb', 7, 9, 8, 8], 'alternaria' => ['spore', 5, 10, 7, 8], 'cladosporium' => ['spore', 5, 10, 7, 8],
        'hasel'    => ['tree', 1, 3, 2, 2], 'erle' => ['tree', 2, 4, 2, 3], 'zypress' => ['conifer', 2, 4, 3, 3], 'eibe' => ['conifer', 2, 4, 3, 3],
        'pappel'   => ['tree', 3, 4, 3, 3], 'weide' => ['tree', 3, 4, 4, 4], 'hainbuche' => ['tree', 4, 5, 4, 4], 'esche' => ['tree', 3, 5, 4, 4],
        'birke'    => ['tree', 3, 5, 4, 4], 'platane' => ['tree', 4, 5, 4, 4], 'eiche' => ['tree', 4, 5, 5, 5], 'buche' => ['tree', 4, 5, 5, 5],
        'kiefer'   => ['conifer', 5, 6, 5, 5], 'föhre' => ['conifer', 5, 6, 5, 5], 'ölbaum' => ['tree', 5, 6, 5, 5], 'olive' => ['tree', 5, 6, 5, 5],
        'walnuss'  => ['tree', 5, 6, 5, 5], 'linde' => ['tree', 6, 7, 6, 6], 'kastanie' => ['tree', 6, 7, 6, 6], 'götterbaum' => ['tree', 6, 7, 6, 6],
        'gräser'   => ['grass', 5, 8, 5, 6], 'gras' => ['grass', 5, 8, 5, 6], 'roggen' => ['grass', 5, 6, 5, 5], 'wegerich' => ['herb', 5, 8, 6, 7],
        'ampfer'   => ['herb', 5, 7, 5, 6], 'nessel' => ['herb', 6, 9, 7, 8], 'beifuß' => ['herb', 7, 9, 8, 8], 'beifuss' => ['herb', 7, 9, 8, 8],
        'ragweed'  => ['herb', 8, 10, 8, 9], 'traubenkraut' => ['herb', 8, 10, 8, 9], 'gänsefuß' => ['herb', 7, 9, 8, 8], 'pilz' => ['spore', 5, 10, 7, 8],
        'birch'    => ['tree', 3, 5, 4, 4], 'hazel' => ['tree', 1, 3, 2, 2], 'alder' => ['tree', 2, 4, 2, 3], 'grass' => ['grass', 5, 8, 5, 6],
        'mugwort'  => ['herb', 7, 9, 8, 8], 'spore' => ['spore', 5, 10, 7, 8]
    ];
    // SVG content (24×24, stroke) per category
    private const ICONS = [
        'tree'    => '<path d="M12 21v-6.5"/><path d="M12 14.5c-3.9 0-6.5-2.4-6.5-5.6C5.5 5.5 8.4 3 12 3s6.5 2.5 6.5 5.9c0 3.2-2.6 5.6-6.5 5.6z"/><path d="M12 11.5l-2.4-2.2M12 13l2.6-2.4"/>',
        'conifer' => '<path d="M12 2.8l-4.6 6.4h2.6L6 15h4.2L7.4 19h9.2l-2.8-4H18l-4-5.8h2.6z"/><path d="M12 19v2.2"/>',
        'grass'   => '<path d="M12 21.5V7"/><path d="M12 7.5c-1.8-.6-2.8-2-2.8-4 1.8.6 2.8 2 2.8 4zM12 7.5c1.8-.6 2.8-2 2.8-4-1.8.6-2.8 2-2.8 4z"/><path d="M12 12c-1.9-.6-3-2.1-3-4.2 1.9.6 3 2.1 3 4.2zM12 12c1.9-.6 3-2.1 3-4.2-1.9.6-3 2.1-3 4.2z"/><path d="M12 16.5c-1.9-.6-3-2.1-3-4.2 1.9.6 3 2.1 3 4.2zM12 16.5c1.9-.6 3-2.1 3-4.2-1.9.6-3 2.1-3 4.2z"/>',
        'herb'    => '<path d="M12 21.5V5"/><path d="M12 9.5C9.2 9.5 7 7.6 7 4.8c2.8 0 5 1.9 5 4.7zM12 13c2.8 0 5-1.9 5-4.7-2.8 0-5 1.9-5 4.7zM12 17.5c-2.8 0-5-1.9-5-4.7 2.8 0 5 1.9 5 4.7z"/>',
        'spore'   => '<circle cx="8" cy="8.5" r="3"/><circle cx="16.2" cy="7.2" r="2"/><circle cx="14.5" cy="15.5" r="3.6"/><circle cx="6.8" cy="17" r="1.7"/><path d="M14.5 13.6v.01M13 16.6v.01M16 16.8v.01"/>',
        'pollen'  => '<circle cx="12" cy="12" r="6.5"/><circle cx="12" cy="12" r="2.2"/><path d="M12 3v2.5M12 18.5V21M3 12h2.5M18.5 12H21M5.6 5.6l1.8 1.8M16.6 16.6l1.8 1.8M5.6 18.4l1.8-1.8M16.6 7.4l1.8-1.8"/>',
        'calm'    => '<path d="M5 19c0-8 5.5-13.5 14-14 0 8.5-5.6 14-14 14z"/><path d="M5 19l7.5-7.5"/>'
    ];

    public function Create(): void
    {
        parent::Create();

        $this->RegisterPropertyString('ApiKey', '');
        $this->RegisterPropertyString('Country', 'AT');
        $this->RegisterPropertyString('Language', 'de');
        $this->RegisterPropertyString('Location', '{"latitude":0,"longitude":0}');
        $this->RegisterPropertyInteger('UpdateInterval', 4);
        $this->RegisterPropertyInteger('ImageMedia', 0);
        $this->RegisterPropertyInteger('TileTheme', 0);
        $this->RegisterPropertyInteger('TileLayout', 0);
        $this->RegisterPropertyBoolean('OnlyLoaded', false);
        $this->RegisterPropertyString('MyAllergens', '[]');
        $this->RegisterPropertyBoolean('ShowStatusTile', true);
        $this->RegisterPropertyBoolean('AllergenVariables', true);

        $this->RegisterAttributeString('Data', '');
        $this->RegisterAttributeInteger('Fetched', 0);
        $this->RegisterAttributeString('LastError', '');
        $this->RegisterAttributeString('MapCache', '');

        $this->RegisterTimer('Update', 0, 'POLAT_Update($_IPS[\'TARGET\']);');
        $this->RegisterTimer('DayChange', 0, 'POLAT_DayChange($_IPS[\'TARGET\']);');
        $this->SetVisualizationType(1);
    }

    public function ApplyChanges(): void
    {
        parent::ApplyChanges();

        $this->RegisterVariableString('Hint', $this->Translate('Daily hint'), '', 1);
        $this->RegisterVariableInteger('RiskToday', $this->Translate('Allergy risk today (0-10)'), '', 2);
        $this->RegisterVariableInteger('RiskTomorrow', $this->Translate('Allergy risk tomorrow (0-10)'), '', 3);
        $this->RegisterVariableInteger('LastUpdate', $this->Translate('Last update'), '~UnixTimestamp', 4);
        $this->RegisterVariableString('Country', $this->Translate('Country'), '', 6);
        $this->SetValueIfChanged('Country', $this->CountryName());
        $this->MaintainVariable('StatusTile', $this->Translate('Status tile'), VARIABLETYPE_STRING, '~HTMLBox', 5, $this->ReadPropertyBoolean('ShowStatusTile'));
        if (!$this->ReadPropertyBoolean('AllergenVariables')) {
            foreach (IPS_GetChildrenIDs($this->InstanceID) as $child) {
                $ident = IPS_GetObject($child)['ObjectIdent'];
                if (str_starts_with($ident, 'Allergen')) {
                    $this->UnregisterVariable($ident);
                }
            }
        }

        foreach ($this->GetReferenceList() as $reference) {
            $this->UnregisterReference($reference);
        }
        $media = $this->ReadPropertyInteger('ImageMedia');
        if ($media > 0 && IPS_MediaExists($media)) {
            $this->RegisterReference($media);
        }

        $this->SetTimerInterval('DayChange', $this->MillisecondsToMidnight());
        $status = $this->CheckConfiguration();
        if ($status !== IS_ACTIVE) {
            $this->SetStatus($status);
            $this->SetTimerInterval('Update', 0);
            $this->Render();
            return;
        }
        $this->SetTimerInterval('Update', max(1, $this->ReadPropertyInteger('UpdateInterval')) * 3600 * 1000);
        if (IPS_GetKernelRunlevel() === KR_READY) {
            $this->Update();
        } else {
            $this->RegisterMessage(0, IPS_KERNELSTARTED);
            $this->Render();
        }
    }

    public function MessageSink($TimeStamp, $SenderID, $Message, $Data): void
    {
        if ($Message === IPS_KERNELSTARTED) {
            $this->UnregisterMessage(0, IPS_KERNELSTARTED);
            $this->Update();
        }
    }

    public function GetConfigurationForm(): string
    {
        $form = json_decode((string) file_get_contents(__DIR__ . '/form.json'), true);
        $options = [];
        foreach (self::COUNTRIES as $country => $name) {
            $options[] = ['caption' => $this->Translate($name) . ' (' . $country . ')', 'value' => $country];
        }
        foreach ($form['elements'] as &$element) {
            if (($element['type'] ?? '') === 'ExpansionPanel') {
                foreach ($element['items'] as &$item) {
                    if (($item['name'] ?? '') === 'Country') {
                        $item['options'] = $options;
                    }
                    if (($item['name'] ?? '') === 'MyAllergens') {
                        $item['values'] = $this->AllergenListValues();
                    }
                    if (($item['name'] ?? '') === 'MyAllergensHint') {
                        $item['visible'] = $this->Forecast()['allergens'] === [];
                    }
                    if (($item['name'] ?? '') === 'MyAllergensLost') {
                        $item['visible'] = $this->MyAllergensLost();
                    }
                }
                unset($item);
            }
        }
        unset($element);
        $error = $this->ReadAttributeString('LastError');
        $fetched = $this->ReadAttributeInteger('Fetched');
        $form['actions'][1]['caption'] = $fetched > 0
            ? sprintf($this->Translate('Last successful update: %s'), date('d.m.Y H:i', $fetched)) . ($error !== '' ? ' – ' . $error : '')
            : ($error !== '' ? $error : $this->Translate('No data yet'));
        return (string) json_encode($form);
    }

    public function GetVisualizationTile(): string
    {
        $data = $this->TileData();
        $data['img'] = $this->ImageDataURL();
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
        return str_replace('/*__DATA__*/null', (string) $json, (string) file_get_contents(__DIR__ . '/tile.html'));
    }

    /**
     * Announcement interface v1 (used by announcement modules such as "Info Announcements").
     * $Context: morning, noon, evening or now. Morning, noon and now report today, evening reports tomorrow.
     * Only own allergens (all if none is ticked) with load > 0; nothing if none is loaded.
     * Returns JSON {"version":1,"source":…,"items":[{"topic","text","severity" 0 info/1 notice/2 alert,"reason"}]}.
     */
    public function GetAnnouncement(string $Context): string
    {
        $day = strtolower(trim($Context)) === 'evening' ? 1 : 0;
        $forecast = $this->Forecast();
        $items = [];
        if (isset($forecast['days'][$day])) {
            $allergens = $forecast['allergens'];
            if ($this->MyAllergens() !== []) {
                $allergens = array_filter($allergens, fn ($a) => !empty($a['mine']));
            }
            $loaded = array_values(array_filter($allergens, fn ($a) => ($a['levels'][$day] ?? 0) > 0));
            usort($loaded, fn ($a, $b) => $b['levels'][$day] <=> $a['levels'][$day]);
            $parts = [];
            foreach ($loaded as $allergen) {
                $short = $this->ShortTitle($allergen['title']);
                if (!isset($parts[$short])) {
                    $parts[$short] = $short . ' ' . $this->LevelName($allergen['levels'][$day]);
                }
            }
            if ($parts !== []) {
                $max = (int) $loaded[0]['levels'][$day];
                $format = $day === 0 ? 'Pollen today: %s.' : 'Pollen tomorrow: %s.';
                $items[] = [
                    'topic'    => 'pollen',
                    'text'     => sprintf($this->Translate($format), implode(', ', array_slice(array_values($parts), 0, 6))),
                    'severity' => $max >= 3 ? 2 : ($max === 2 ? 1 : 0),
                    'reason'   => $max >= 3 ? $this->Translate('Pollen') : ''
                ];
            }
        }
        return (string) json_encode(['version' => 1, 'source' => IPS_GetName($this->InstanceID), 'items' => $items], JSON_UNESCAPED_UNICODE);
    }

    /** Loads the forecast from polleninformation.at and updates variables and tiles. */
    public function Update(): bool
    {
        $status = $this->CheckConfiguration();
        if ($status !== IS_ACTIVE) {
            $this->SetStatus($status);
            return false;
        }
        $location = $this->GetLocation();
        $url = self::API_URL . '?' . http_build_query([
            'country'   => $this->ReadPropertyString('Country'),
            'lang'      => $this->ReadPropertyString('Language'),
            'latitude'  => round($location['latitude'], 4),
            'longitude' => round($location['longitude'], 4),
            'apikey'    => trim($this->ReadPropertyString('ApiKey'))
        ]);
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
            CURLOPT_USERAGENT      => 'Symcon PollenForecast/1.20'
        ]);
        $response = curl_exec($curl);
        $error = curl_error($curl);
        $http = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        $json = is_string($response) ? json_decode($response, true) : null;
        if (is_array($json) && isset($json['error'])) {
            $this->Fail(self::STATUS_INVALID_KEY, sprintf($this->Translate('Error of the data interface: %s'), (string) $json['error']));
            return false;
        }
        if ($response === false || $http !== 200 || !is_array($json) || !isset($json['contamination']) || !is_array($json['contamination'])) {
            $this->Fail(self::STATUS_CONNECTION, sprintf($this->Translate('Connection error (HTTP %d) %s'), $http, $error));
            return false;
        }

        $this->WriteAttributeString('Data', (string) json_encode($json));
        $this->WriteAttributeInteger('Fetched', time());
        $this->WriteAttributeString('LastError', '');
        $this->SetValue('LastUpdate', time());
        $this->SetStatus(IS_ACTIVE);
        $this->UpdateMapCache();
        $this->Render();
        return true;
    }

    /** Called shortly after midnight: today's values move one day on, then fresh data is loaded. */
    public function DayChange(): void
    {
        $this->SetTimerInterval('DayChange', $this->MillisecondsToMidnight());
        $this->Render();
        if ($this->CheckConfiguration() === IS_ACTIVE) {
            $this->Update();
        }
    }

    private function Fail(int $status, string $message): void
    {
        $previous = $this->ReadAttributeString('LastError');
        $this->WriteAttributeString('LastError', $message);
        if ($previous !== $message) {
            $this->LogMessage($message, KL_WARNING);
        }
        // keep the last data, the forecast stays usable for some days
        $this->SetStatus($status);
        $this->Render();
    }

    private function CheckConfiguration(): int
    {
        if (trim($this->ReadPropertyString('ApiKey')) === '') {
            return self::STATUS_NO_KEY;
        }
        $location = $this->GetLocation();
        if ($location['latitude'] == 0 && $location['longitude'] == 0) {
            return self::STATUS_NO_LOCATION;
        }
        return IS_ACTIVE;
    }

    /** Own location or, if not set, the location of the location control. */
    private function GetLocation(): array
    {
        $location = json_decode($this->ReadPropertyString('Location'), true);
        $lat = (float) ($location['latitude'] ?? 0);
        $lon = (float) ($location['longitude'] ?? 0);
        if ($lat == 0 && $lon == 0) {
            $ids = IPS_GetInstanceListByModuleID(self::LOCATION_CONTROL);
            if ($ids !== []) {
                $location = json_decode((string) @IPS_GetProperty($ids[0], 'Location'), true);
                $lat = (float) ($location['latitude'] ?? 0);
                $lon = (float) ($location['longitude'] ?? 0);
            }
        }
        return ['latitude' => $lat, 'longitude' => $lon];
    }

    private function MillisecondsToMidnight(): int
    {
        $next = mktime(0, 2, 0, (int) date('n'), (int) date('j') + 1, (int) date('Y'));
        return max(60, $next - time()) * 1000;
    }

    /** Number of calendar days between the download and today (data index 1 = day of download). */
    private function DayOffset(): int
    {
        $fetched = $this->ReadAttributeInteger('Fetched');
        if ($fetched <= 0) {
            return 0;
        }
        $from = mktime(0, 0, 0, (int) date('n', $fetched), (int) date('j', $fetched), (int) date('Y', $fetched));
        $to = mktime(0, 0, 0, (int) date('n'), (int) date('j'), (int) date('Y'));
        return max(0, (int) round(($to - $from) / 86400));
    }

    /** Forecast from today on: days (risk, hourly risk) and allergens (levels per day). */
    private function Forecast(): array
    {
        $raw = json_decode($this->ReadAttributeString('Data'), true);
        if (!is_array($raw)) {
            return ['days' => [], 'allergens' => []];
        }
        $offset = $this->DayOffset();
        $days = [];
        for ($i = 1 + $offset; $i <= 4; $i++) {
            $hourly = $raw['allergyrisk_hourly']['allergyrisk_hourly_' . $i] ?? [];
            $days[] = [
                'risk'   => isset($raw['allergyrisk']['allergyrisk_' . $i]) ? (int) $raw['allergyrisk']['allergyrisk_' . $i] : null,
                'hourly' => is_array($hourly) ? array_map('intval', array_values($hourly)) : []
            ];
        }
        $allergens = [];
        foreach ($raw['contamination'] ?? [] as $entry) {
            if (!is_array($entry) || !isset($entry['poll_id'])) {
                continue;
            }
            $levels = [];
            for ($i = 1 + $offset; $i <= 4; $i++) {
                $levels[] = max(0, min(4, (int) ($entry['contamination_' . $i] ?? 0)));
            }
            $title = trim((string) ($entry['poll_title'] ?? ''));
            [$category, $from, $to, $peakFrom, $peakTo] = $this->Classify($title);
            $allergens[] = ['id' => (int) $entry['poll_id'], 'title' => $title, 'levels' => $levels, 'cat' => $category, 'from' => $from, 'to' => $to,
                'peakFrom'       => $peakFrom, 'peakTo' => $peakTo, 'mine' => $this->IsMine($title)];
        }
        return ['days' => $days, 'allergens' => $allergens];
    }

    /** Category (icon), typical season and main flowering (months) of an allergen, by Latin or German name. */
    private function Classify(string $title): array
    {
        $name = $this->Lower($title);
        foreach (self::ALLERGENS as $key => $info) {
            if (str_contains($name, $key)) {
                return $info;
            }
        }
        return ['herb', 0, 0, 0, 0];
    }

    private function Lower(string $text): string
    {
        return strtolower(str_replace(['Ä', 'Ö', 'Ü'], ['ä', 'ö', 'ü'], $text));
    }

    /**
     * Names of the own allergens (lower case): from the selection list (JSON rows {Name, Mine})
     * or, for 1.18 configurations, from comma, semicolon or line separated text.
     */
    private function MyAllergens(): array
    {
        $raw = trim($this->ReadPropertyString('MyAllergens'));
        $rows = json_decode($raw, true);
        if (is_array($rows)) {
            $names = [];
            foreach ($rows as $row) {
                if (is_array($row) && !empty($row['Mine']) && trim((string) ($row['Name'] ?? '')) !== '') {
                    $names[] = $this->Lower(trim((string) $row['Name']));
                }
            }
            return $names;
        }
        $parts = preg_split('/[,;\n]+/', $this->Lower($raw)) ?: [];
        return array_values(array_filter(array_map('trim', $parts), fn ($p) => $p !== ''));
    }

    /** True if ticks were saved without allergen names (list column without edit field, versions up to 1.23). */
    private function MyAllergensLost(): bool
    {
        $rows = json_decode($this->ReadPropertyString('MyAllergens'), true);
        if (!is_array($rows)) {
            return false;
        }
        foreach ($rows as $row) {
            if (is_array($row) && !empty($row['Mine']) && trim((string) ($row['Name'] ?? '')) === '') {
                return true;
            }
        }
        return false;
    }

    /** True if the allergen is one of the own allergens (same short name, or part of the name for typed text). */
    private function IsMine(string $title): bool
    {
        $name = $this->Lower($title);
        $short = $this->Lower($this->ShortTitle($title));
        foreach ($this->MyAllergens() as $mine) {
            if ($mine === $short || str_contains($name, $mine)) {
                return true;
            }
        }
        return false;
    }

    /** Rows of the selection list "My allergens": all allergens of the data, sorted by start of the season, plus selected ones without data. */
    private function AllergenListValues(): array
    {
        $allergens = $this->Forecast()['allergens'];
        usort($allergens, fn ($a, $b) => [$a['from'] ?: 13, $this->ShortTitle($a['title'])] <=> [$b['from'] ?: 13, $this->ShortTitle($b['title'])]);
        $rows = [];
        $seen = [];
        foreach ($allergens as $allergen) {
            $short = $this->ShortTitle($allergen['title']);
            if (isset($seen[$this->Lower($short)])) {
                continue;
            }
            $seen[$this->Lower($short)] = true;
            $rows[] = ['Name' => $short, 'Mine' => $this->IsMine($allergen['title'])];
        }
        foreach ($this->MyAllergens() as $mine) {
            $found = false;
            foreach (array_keys($seen) as $name) {
                if ($name === $mine || str_contains($name, $mine)) {
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                $rows[] = ['Name' => ucfirst($mine), 'Mine' => true];
            }
        }
        return $rows;
    }

    /** Time until the start of the season as text, e.g. "in about 4 weeks". */
    private function TimeUntil(int $month): string
    {
        $today = mktime(0, 0, 0, (int) date('n'), (int) date('j'), (int) date('Y'));
        $year = (int) date('Y') + ($month < (int) date('n') || ($month === (int) date('n') && (int) date('j') > 1) ? 1 : 0);
        $days = (int) round((mktime(0, 0, 0, $month, 1, $year) - $today) / 86400);
        if ($days < 14) {
            return sprintf($this->Translate('in about %d days'), max(1, $days));
        }
        if ($days <= 56) {
            return sprintf($this->Translate('in about %d weeks'), (int) round($days / 7));
        }
        return sprintf($this->Translate('in about %d months'), (int) round($days / 30.44));
    }

    /** True if no allergen and no allergy risk is above 0 on any day. */
    private function IsQuiet(array $forecast): bool
    {
        foreach ($forecast['days'] as $day) {
            if (($day['risk'] ?? 0) > 0) {
                return false;
            }
        }
        foreach ($forecast['allergens'] as $allergen) {
            if (max($allergen['levels'] ?: [0]) > 0) {
                return false;
            }
        }
        return true;
    }

    /** Allergens whose typical season starts next (outside the season), at most $count different start months; only own allergens if set. */
    private function NextSeason(array $allergens, int $count = 3): array
    {
        $month = (int) date('n');
        $mine = array_filter($allergens, fn ($a) => !empty($a['mine']) && $a['from'] > 0);
        if ($mine !== []) {
            $allergens = $mine;
        }
        $next = [];
        foreach ($allergens as $allergen) {
            if ($allergen['from'] <= 0) {
                continue;
            }
            $in = $allergen['from'] <= $allergen['to']
                ? ($month >= $allergen['from'] && $month <= $allergen['to'])
                : ($month >= $allergen['from'] || $month <= $allergen['to']);
            $distance = $in ? 0 : ($allergen['from'] - $month + 12) % 12;
            $next[] = ['title' => $this->ShortTitle($allergen['title']), 'cat' => $allergen['cat'], 'from' => $allergen['from'], 'in' => $in, 'distance' => $distance,
                'when'         => $in ? $this->Translate('in season') : $this->TimeUntil($allergen['from'])];
        }
        usort($next, fn ($a, $b) => [$a['distance'], $a['from'], $a['title']] <=> [$b['distance'], $b['from'], $b['title']]);
        $months = [];
        $result = [];
        foreach ($next as $entry) {
            if (!in_array($entry['from'], $months, true)) {
                if (count($months) >= $count) {
                    break;
                }
                $months[] = $entry['from'];
            }
            $result[] = $entry;
        }
        return array_slice($result, 0, 4);
    }

    private function MonthName(int $month): string
    {
        return $this->Translate(['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'][max(1, min(12, $month)) - 1]);
    }

    private function Icon(string $category, string $class = 'ic'): string
    {
        return '<svg class="' . $class . '" viewBox="0 0 24 24">' . (self::ICONS[$category] ?? self::ICONS['herb']) . '</svg>';
    }

    private function LevelName(int $level): string
    {
        return $this->Translate(['none', 'low', 'moderate', 'high', 'very high'][max(0, min(4, $level))]);
    }

    private function RiskLevel(?int $risk): int
    {
        if ($risk === null || $risk <= 0) {
            return 0;
        }
        return $risk <= 3 ? 1 : ($risk <= 6 ? 2 : ($risk <= 8 ? 3 : 4));
    }

    /** Short name of an allergen: "Gräser (Poaceae)" → "Gräser". */
    private function ShortTitle(string $title): string
    {
        $short = trim((string) preg_replace('/\s*\(.*\)\s*$/u', '', $title));
        return $short === '' ? $title : $short;
    }

    /** Hint for today, e.g. "Allergierisiko mäßig (5/10). Gräser hoch, Birke gering." */
    private function HintText(array $forecast): string
    {
        if ($forecast['days'] === []) {
            return '';
        }
        $risk = $forecast['days'][0]['risk'];
        $loaded = array_filter($forecast['allergens'], fn ($a) => $a['levels'][0] > 0);
        if (($risk ?? 0) <= 0 && $loaded === []) {
            return $this->Translate('No load.');
        }
        usort($loaded, fn ($a, $b) => $b['levels'][0] <=> $a['levels'][0]);
        $parts = [];
        foreach (array_slice($loaded, 0, 4) as $allergen) {
            $parts[] = $this->ShortTitle($allergen['title']) . ' ' . $this->LevelName($allergen['levels'][0]);
        }
        $text = sprintf($this->Translate('Allergy risk %s (%d/10).'), $this->LevelName($this->RiskLevel($risk)), (int) $risk);
        return $parts === [] ? $text : $text . ' ' . implode(', ', $parts) . '.';
    }

    private function DayLabels(int $count): array
    {
        $weekdays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
        $long = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        $labels = [];
        for ($i = 0; $i < $count; $i++) {
            $ts = strtotime('+' . $i . ' day');
            $w = (int) date('w', $ts);
            $relative = $i === 0 ? $this->Translate('Today') : ($i === 1 ? $this->Translate('Tomorrow') : '');
            $labels[] = [
                'name'  => $relative !== '' ? $relative : $this->Translate($weekdays[$w]),
                'long'  => $relative !== '' ? $relative . ' · ' . $this->Translate($weekdays[$w]) : $this->Translate($long[$w]),
                'date'  => date('j.n.', $ts)
            ];
        }
        return $labels;
    }

    /** Selected country as "Austria (AT)" in the language of the system. */
    private function CountryName(): string
    {
        $country = $this->ReadPropertyString('Country');
        return isset(self::COUNTRIES[$country]) ? $this->Translate(self::COUNTRIES[$country]) . ' (' . $country . ')' : $country;
    }

    /** Writes variables, status tile and the instance tile. */
    private function Render(): void
    {
        $forecast = $this->Forecast();
        $this->SetValueIfChanged('Hint', $this->HintText($forecast));
        $this->SetValueIfChanged('RiskToday', (int) ($forecast['days'][0]['risk'] ?? 0));
        $this->SetValueIfChanged('RiskTomorrow', (int) ($forecast['days'][1]['risk'] ?? 0));
        if ($this->ReadPropertyBoolean('AllergenVariables')) {
            foreach ($forecast['allergens'] as $index => $allergen) {
                $ident = 'Allergen' . $allergen['id'];
                $this->MaintainVariable($ident, $this->ShortTitle($allergen['title']) . ' (0-4)', VARIABLETYPE_INTEGER, '', 100 + $index, true);
                $this->SetValueIfChanged($ident, $allergen['levels'][0]);
            }
        }
        if ($this->ReadPropertyBoolean('ShowStatusTile')) {
            $this->SetValueIfChanged('StatusTile', $this->StatusTileHTML($forecast));
        }
        $this->UpdateVisualizationValue((string) json_encode($this->TileData($forecast), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function SetValueIfChanged(string $ident, $value): void
    {
        if (@$this->GetIDForIdent($ident) && $this->GetValue($ident) !== $value) {
            $this->SetValue($ident, $value);
        }
    }

    private function TileData(?array $forecast = null): array
    {
        $forecast ??= $this->Forecast();
        $theme = $this->ReadPropertyInteger('TileTheme');
        $translate = [];
        foreach (['Allergy risk', 'Today', 'Tomorrow', 'Allergy risk in the course of the day', 'No data yet', 'No pollen load',
            'Source: Austrian Pollen Information Service, www.polleninformation.at', 'as of', 'none', 'low', 'moderate', 'high', 'very high',
            'No pollen flight', 'No pollen load in the next days', 'Monitored allergens', 'Trees', 'Conifers', 'Grasses', 'Herbs', 'Fungal spores',
            'in season', 'from', 'Pollen calendar (typical season, Central Europe)', 'Next:', 'Main flowering', 'Today', 'My allergens', 'typical flowering', 'Show only my allergens', 'more allergens'] as $text) {
            $translate[$text] = $this->Translate($text);
        }
        $status = $this->GetStatus();
        $fetched = $this->ReadAttributeInteger('Fetched');
        $next = $this->NextSeason($forecast['allergens']);
        foreach ($next as &$entry) {
            $entry['month'] = $this->MonthName($entry['from']);
        }
        unset($entry);
        return [
            'theme'     => $theme,
            'layout'    => $this->ReadPropertyInteger('TileLayout'),
            'onlyLoaded'=> $this->ReadPropertyBoolean('OnlyLoaded'),
            'quiet'     => $forecast['days'] !== [] && $this->IsQuiet($forecast),
            'next'      => $next,
            'icons'     => self::ICONS,
            'month'     => (int) date('n'),
            'day'       => (int) date('j'),
            'mdays'     => (int) date('t'),
            'hasMine'   => $this->MyAllergens() !== [],
            'months'    => array_map(fn ($m) => $this->MonthName($m), range(1, 12)),
            'days'      => $forecast['days'],
            'labels'    => $this->DayLabels(count($forecast['days'])),
            'allergens' => $forecast['allergens'],
            'hint'      => $this->HintText($forecast),
            'hour'      => (int) date('G'),
            'fetched'   => $fetched > 0 ? date('d.m. H:i', $fetched) : '',
            'country'   => $this->CountryName(),
            'name'      => IPS_GetName($this->InstanceID),
            'location'  => $this->GetLocation(),
            'error'     => $status >= 200 ? $this->StatusText($status) : '',
            't'         => $translate
        ];
    }

    private function StatusText(int $status): string
    {
        switch ($status) {
            case self::STATUS_NO_KEY:
                return $this->Translate('Please enter the API key of polleninformation.at');
            case self::STATUS_NO_LOCATION:
                return $this->Translate('No location set');
            case self::STATUS_INVALID_KEY:
                return $this->ReadAttributeString('LastError');
            default:
                return $this->Translate('Connection error, showing the last data');
        }
    }

    /** Image of the selected media object as data URL (only sent with the initial tile). */
    private function ImageDataURL(): string
    {
        $media = $this->ReadPropertyInteger('ImageMedia');
        if ($media <= 0 || !IPS_MediaExists($media)) {
            return '';
        }
        $info = IPS_GetMedia($media);
        if ((int) $info['MediaType'] !== MEDIATYPE_IMAGE) {
            return '';
        }
        $content = (string) @IPS_GetMediaContent($media);
        if ($content === '') {
            return '';
        }
        $extension = strtolower(pathinfo((string) $info['MediaFile'], PATHINFO_EXTENSION));
        $mime = ['png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp', 'svg' => 'image/svg+xml'][$extension] ?? 'image/jpeg';
        return 'data:' . $mime . ';base64,' . $content;
    }

    /**
     * Loads the 2×2 OpenStreetMap tiles around the location once (zoom 10) and keeps them as data URLs.
     * The status tile is an HTML box without referrer, so the browser cannot load OSM tiles there itself.
     */
    private function UpdateMapCache(): void
    {
        $location = $this->GetLocation();
        if ($location['latitude'] == 0 && $location['longitude'] == 0) {
            return;
        }
        $zoom = 10;
        $key = round($location['latitude'], 4) . ',' . round($location['longitude'], 4) . ',' . $zoom;
        $cache = json_decode($this->ReadAttributeString('MapCache'), true);
        if (is_array($cache) && ($cache['key'] ?? '') === $key && count($cache['tiles'] ?? []) === 4) {
            return;
        }
        $n = 2 ** $zoom;
        $lat = deg2rad($location['latitude']);
        $xt = ($location['longitude'] + 180) / 360 * $n;
        $yt = (1 - log(tan($lat) + 1 / cos($lat)) / M_PI) / 2 * $n;
        $x0 = (int) floor($xt - 0.5);
        $y0 = (int) floor($yt - 0.5);
        $tiles = [];
        foreach ([[0, 0], [1, 0], [0, 1], [1, 1]] as [$dx, $dy]) {
            $curl = curl_init('https://tile.openstreetmap.org/' . $zoom . '/' . ((($x0 + $dx) % $n + $n) % $n) . '/' . ($y0 + $dy) . '.png');
            curl_setopt_array($curl, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 15,
                CURLOPT_CONNECTTIMEOUT => 8,
                CURLOPT_USERAGENT      => 'SymconPollenForecast/1.20 (+https://github.com/cbeham1/SymconPollen)'
            ]);
            $png = curl_exec($curl);
            $http = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
            curl_close($curl);
            if (!is_string($png) || $http !== 200 || strlen($png) < 100) {
                $this->SendDebug('MapCache', 'Tile ' . $dx . '/' . $dy . ' HTTP ' . $http, 0);
                return;
            }
            $tiles[] = 'data:image/png;base64,' . base64_encode($png);
        }
        $this->WriteAttributeString('MapCache', (string) json_encode([
            'key'   => $key,
            'fx'    => ($xt - $x0) / 2,
            'fy'    => ($yt - $y0) / 2,
            'tiles' => $tiles
        ]));
    }

    /** Compact status tile: location map fading into the card, load level with scale, the next days and the main (or next) allergens. */
    private function StatusTileHTML(array $forecast): string
    {
        $e = fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
        $days = $forecast['days'];
        $today = $days[0]['risk'] ?? null;
        $level = $this->RiskLevel($today);
        $quiet = $days !== [] && $this->IsQuiet($forecast);
        $color = $quiet ? '#5fb37a' : self::LEVEL_COLORS[$level];

        // head: load level of today with the risk as number and as scale
        $number = '';
        $scale = '';
        if ($days === []) {
            $headline = $this->Translate('No data yet');
        } elseif ($quiet) {
            $headline = $this->Translate('No pollen flight');
        } else {
            $headline = $this->LevelName($level);
            $number = '<div class="nr">' . (int) $today . '<small>/10</small></div>';
            for ($i = 1; $i <= 10; $i++) {
                $scale .= '<i' . ($i <= (int) $today ? ' class="on"' : '') . '></i>';
            }
            $scale = '<div class="sc">' . $scale . '</div>';
        }
        $status = $this->GetStatus();
        $sub = $status >= 200 ? $this->StatusText($status) : ($quiet ? $this->Translate('No pollen load in the next days') : '');

        // the following days
        $next = '';
        if ($days !== [] && !$quiet) {
            foreach ($this->DayLabels(count($days)) as $index => $label) {
                if ($index === 0) {
                    continue;
                }
                $risk = $days[$index]['risk'];
                $l = $this->RiskLevel($risk);
                $next .= '<div style="--k:' . self::LEVEL_COLORS[$l] . '"><span>' . $e($label['name']) . '</span><b>' . ($risk ?? '–') . '</b><em>'
                    . $e($this->LevelName($l)) . '</em></div>';
            }
            $next = $next === '' ? '' : '<div class="dy">' . $next . '</div>';
        }

        // chips: next allergens (off-season) or main allergens with their level
        $chips = '';
        $caption = '';
        if ($quiet) {
            foreach ($this->NextSeason($forecast['allergens']) as $entry) {
                $c = self::CATEGORY_COLORS[$entry['cat']] ?? self::CATEGORY_COLORS['herb'];
                $chips .= '<span style="--k:' . $c . '">' . $this->Icon($entry['cat']) . '<b>' . $e($entry['title']) . '</b><em>' . $e($entry['when']) . '</em></span>';
            }
            $caption = $chips === '' ? '' : '<div class="nl">' . $e($this->Translate('Next:')) . '</div>';
        } else {
            $loaded = array_filter($forecast['allergens'], fn ($a) => ($a['levels'][0] ?? 0) > 0);
            usort($loaded, fn ($a, $b) => $b['levels'][0] <=> $a['levels'][0]);
            foreach (array_slice($loaded, 0, 3) as $allergen) {
                $l = $allergen['levels'][0];
                $chips .= '<span style="--k:' . self::LEVEL_COLORS[$l] . '">' . $this->Icon($allergen['cat']) . '<b>' . $e($this->ShortTitle($allergen['title']))
                    . '</b><em>' . $e($this->LevelName($l)) . '</em></span>';
            }
        }
        $chips = $chips === '' ? '' : '<div class="cs">' . $chips . '</div>';

        // map from the cached OpenStreetMap tiles (2×2), always large enough to fill its area with the location in the middle
        $map = '';
        $cache = json_decode($this->ReadAttributeString('MapCache'), true);
        if (is_array($cache) && count($cache['tiles'] ?? []) === 4) {
            $tiles = '';
            foreach ($cache['tiles'] as $index => $tile) {
                $tiles .= '<img alt="" src="' . $tile . '" style="left:' . ($index % 2 * 50) . '%;top:' . (intdiv($index, 2) * 50) . '%">';
            }
            $fx = max(0.05, min(0.95, (float) $cache['fx']));
            $fy = max(0.05, min(0.95, (float) $cache['fy']));
            $size = 'max(' . round(50 / min($fx, 1 - $fx), 1) . 'cqw,' . round(50 / min($fy, 1 - $fy), 1) . 'cqh)';
            $map = '<div class="tl" style="--s:' . $size . ';left:calc(50% - ' . round($fx, 4) . '*var(--s));top:calc(50% - ' . round($fy, 4) . '*var(--s))">' . $tiles . '</div>';
        }
        $map = '<div class="mp' . ($map === '' ? ' no' : '') . '"><div class="mk">' . $map . '</div><i class="pn">' . $this->Icon('calm') . '</i>'
            . ($map === '' ? '' : '<small>© OpenStreetMap</small>') . '</div>';

        $dark = '--map:saturate(.75) brightness(.8);--fg:#eef2f6;--sub:#a3adb8;--card:#26282c;--box:rgba(255,255,255,.055);--off:rgba(255,255,255,.13);--ink:' . $color . ';--mix:#fff 0%';
        $light = '--map:saturate(.8);--fg:#1f2933;--sub:#5d6873;--card:#f7f9fb;--box:rgba(0,0,0,.045);--off:rgba(0,0,0,.12);--ink:color-mix(in srgb,' . $color . ' 62%,#000);--mix:#000 38%';
        $theme = $this->ReadPropertyInteger('TileTheme');
        $vars = '.pw{' . ($theme === 2 ? $light : $dark) . '}';
        if ($theme === 0) {
            $vars .= '@media (prefers-color-scheme: light){.pw:not(.vd){' . $light . '}}.pw.vl{' . $light . '}';
        }
        $css = '<style>'
            . 'html,body{margin:0;height:100%;background:transparent;font-family:"Segoe UI",Roboto,Arial,sans-serif;overflow:hidden}'
            . '.pw{position:relative;height:100%;min-height:120px;container:pw/size;border-radius:12px;color:var(--fg);background:var(--card);overflow:hidden}'
            . '.pw *{box-sizing:border-box}'
            . '.px{position:absolute;inset:0;display:flex;flex-direction:column;border-top:3px solid ' . $color . ';border-radius:12px}'
            // map
            . '.mp{position:relative;flex:1 1 0;min-height:0;container-type:size}'
            . '.mk{position:absolute;inset:0;overflow:hidden;-webkit-mask-image:linear-gradient(#000 55%,transparent);mask-image:linear-gradient(#000 55%,transparent)}'
            . '.mp.no .mk{background:radial-gradient(circle at 50% 50%,' . $color . '40,transparent 70%)}'
            . '.tl{position:absolute;width:var(--s);height:var(--s)}.tl img{position:absolute;width:50%;height:50%;filter:var(--map)}'
            . '.pn{position:absolute;left:50%;top:50%;width:clamp(26px,min(24cqw,34cqh),72px);aspect-ratio:1;transform:translate(-20.8%,-79.2%)}'
            . '.pn .ic{display:block;width:100%;height:100%;stroke:' . $color . ';stroke-width:2.3;filter:drop-shadow(0 0 1.3px #fff) drop-shadow(0 0 1.3px #fff) drop-shadow(0 2px 3px rgba(0,0,0,.6))}'
            . '.pn path:first-child{fill:' . $color . '59}'
            . '.mp small{position:absolute;right:6px;top:6px;font-size:8px;line-height:1;padding:2px 4px;border-radius:3px;background:rgba(255,255,255,.72);color:#333}'
            // text
            . '.ct{flex:none;display:flex;flex-direction:column;gap:clamp(6px,2.4cqmin,14px);padding:0 clamp(12px,5cqmin,22px) clamp(12px,5cqmin,20px)}'
            . '.hd{display:flex;align-items:flex-end;justify-content:space-between;gap:.6em}'
            . '.lb{font-size:clamp(11px,3.8cqmin,15px);font-weight:600;color:var(--sub)}'
            . '.lv{font-size:clamp(20px,10cqmin,40px);font-weight:700;line-height:1.1;color:var(--ink)}.lv.t{font-size:clamp(17px,7.6cqmin,30px)}'
            . '.nr{font-size:clamp(24px,13cqmin,52px);font-weight:700;line-height:.95;white-space:nowrap}.nr small{font-size:.42em;font-weight:600;color:var(--sub)}'
            . '.sb{font-size:clamp(11px,3.8cqmin,15px);color:var(--sub)}'
            . '.sc{display:flex;gap:3px}.sc i{flex:1;height:clamp(5px,1.9cqmin,8px);border-radius:4px;background:var(--off)}.sc i.on{background:' . $color . '}'
            . '.dy{display:flex;gap:clamp(5px,2cqmin,9px)}'
            . '.dy div{flex:1;min-width:0;display:flex;flex-direction:column;align-items:center;padding:.45em .2em .5em;border-radius:9px;background:var(--box);font-size:clamp(10px,3.5cqmin,14px);line-height:1.25}'
            . '.dy span{color:var(--sub)}.dy b{font-size:1.7em;line-height:1.15;color:color-mix(in srgb,var(--k),var(--mix))}.dy em{font-style:normal;font-weight:600}'
            . '.nl{font-size:clamp(10px,3.4cqmin,13px);font-weight:600;color:var(--sub);margin-bottom:-.3em}'
            . '.cs{display:flex;flex-direction:column;gap:clamp(4px,1.6cqmin,7px);font-size:clamp(12px,4cqmin,16px)}'
            . '.cs>span{display:flex;align-items:center;gap:.45em;min-width:0;line-height:1.3}.cs b{font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}'
            . '.cs em{margin-left:auto;font-style:normal;font-weight:600;white-space:nowrap;color:color-mix(in srgb,var(--k),var(--mix))}'
            . '.ic{width:1.3em;height:1.3em;flex:none;fill:none;stroke:color-mix(in srgb,var(--k,' . $color . '),var(--mix));stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}'
            // wide: map on the left; low tiles drop the details
            . '@container pw (min-aspect-ratio:6/5){.px{flex-direction:row;align-items:stretch}.mp{flex:0 0 38%}.ct{flex:1;min-width:0;justify-content:center;padding:clamp(8px,4cqmin,18px) clamp(12px,5cqmin,24px)}'
            . '.mk{-webkit-mask-image:linear-gradient(90deg,#000 60%,transparent);mask-image:linear-gradient(90deg,#000 60%,transparent)}.mp small{right:auto;left:6px;top:auto;bottom:6px}}'
            . '@container pw (max-height:250px){.dy{display:none}.cs>span:nth-child(n+3){display:none}}'
            . '@container pw (max-height:165px){.cs,.nl{display:none}}'
            . '@container pw (max-aspect-ratio:6/5) and (max-height:330px){.cs,.nl{display:none}}'
            . $vars
            . '</style>';

        return $css . '<div class="pw"><div class="px">' . $map . '<div class="ct"><div class="hd"><div>'
            . '<div class="lb">' . $e($this->Translate($days === [] || $quiet ? 'Pollen' : 'Allergy risk')) . '</div>'
            . '<div class="lv' . ($number === '' ? ' t' : '') . '">' . $e($headline) . '</div></div>' . $number . '</div>' . $scale
            . ($sub !== '' ? '<div class="sb">' . $e($sub) . '</div>' : '')
            . $next . $caption . $chips
            . '</div></div></div>'
            . ($theme === 0 ? $this->ThemeScript('pw') : '');
    }

    /** Automatic design: follows the card/text colors that the tile visualization passes to HTML content, otherwise prefers-color-scheme. */
    private function ThemeScript(string $class): string
    {
        return '<script>(function(){var s=getComputedStyle(document.documentElement);'
            . 'function l(n){var v=s.getPropertyValue(n).replace(/[^0-9a-f]/gi,"");if(v.length<6){return -1;}'
            . 'v=v.length===8&&/^ff/i.test(v)?v.slice(2):v.slice(0,6);var c=parseInt(v,16);return 0.299*(c>>16)+0.587*(c>>8&255)+0.114*(c&255);}'
            . 'var b=l("--card-color"),f=l("--content-color");if(b<0){return;}'
            . 'document.querySelectorAll(".' . $class . '").forEach(function(e){e.classList.add(b<(f<0?128:f)?"vd":"vl");});})();</script>';
    }
}
