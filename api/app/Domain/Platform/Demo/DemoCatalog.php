<?php

namespace App\Domain\Platform\Demo;

/**
 * Static, synthetic de_DE reference data for the demo workshop. No Faker:
 * the production image installs without dev dependencies.
 */
final class DemoCatalog
{
    /** @var list<string> */
    public const FIRST_NAMES_MALE = [
        'Thomas', 'Michael', 'Andreas', 'Stefan', 'Christian', 'Markus', 'Frank', 'Jürgen',
        'Klaus', 'Uwe', 'Lukas', 'Jonas', 'Felix', 'Tobias', 'Matthias', 'Sebastian',
        'Florian', 'Daniel', 'Alexander', 'Jan', 'Niklas', 'Bernd', 'Heinz', 'Dirk',
        'Hendrik', 'Moritz', 'Philipp', 'Torsten', 'Ralf', 'Holger',
    ];

    /** @var list<string> */
    public const FIRST_NAMES_FEMALE = [
        'Sabine', 'Andrea', 'Claudia', 'Petra', 'Monika', 'Susanne', 'Birgit', 'Anja',
        'Julia', 'Laura', 'Anna', 'Lea', 'Sarah', 'Katharina', 'Lisa', 'Christina',
        'Nicole', 'Stefanie', 'Melanie', 'Sandra', 'Hannah', 'Marie', 'Sophie', 'Ingrid',
        'Heike', 'Kerstin', 'Martina', 'Jana', 'Carina', 'Elke',
    ];

    /** @var list<string> */
    public const LAST_NAMES = [
        'Müller', 'Schmidt', 'Schneider', 'Fischer', 'Weber', 'Meyer', 'Wagner', 'Becker',
        'Schulz', 'Hoffmann', 'Koch', 'Bauer', 'Richter', 'Klein', 'Wolf', 'Schröder',
        'Neumann', 'Schwarz', 'Zimmermann', 'Braun', 'Krüger', 'Hofmann', 'Hartmann', 'Lange',
        'Schmitt', 'Werner', 'Krause', 'Meier', 'Lehmann', 'Schmid', 'Schulze', 'Maier',
        'Köhler', 'Herrmann', 'König', 'Walter', 'Mayer', 'Huber', 'Kaiser', 'Fuchs',
        'Peters', 'Lang', 'Scholz', 'Möller', 'Weiß', 'Jung', 'Hahn', 'Schubert',
        'Vogel', 'Friedrich', 'Keller', 'Günther', 'Frank', 'Berger', 'Winkler', 'Roth',
        'Beck', 'Lorenz', 'Baumann', 'Franke', 'Albers', 'Hüsing', 'Brinkmann', 'Többen',
        'Lammers', 'Gerdes', 'Janssen', 'Kuhl', 'Robben', 'Wessels',
    ];

    /** @var list<string> */
    public const STREETS = [
        'Hauptstraße', 'Bahnhofstraße', 'Schulstraße', 'Gartenstraße', 'Dorfstraße', 'Bergstraße',
        'Birkenweg', 'Lindenstraße', 'Kirchstraße', 'Waldstraße', 'Ringstraße', 'Mühlenweg',
        'Am Markt', 'Feldstraße', 'Wiesenweg', 'Emsstraße', 'Friedhofstraße', 'Ahornweg',
        'Raiffeisenstraße', 'Kolpingstraße', 'Industriestraße', 'Eichenallee', 'Rosenstraße',
        'Kiefernweg', 'Moorstraße', 'Haselünner Straße', 'Lingener Straße', 'Am Hafen',
    ];

    /** @var list<array{city: string, postal_code: string, area_code: string, plate: string}> */
    public const CITIES = [
        ['city' => 'Meppen', 'postal_code' => '49716', 'area_code' => '05931', 'plate' => 'EL'],
        ['city' => 'Haren (Ems)', 'postal_code' => '49733', 'area_code' => '05932', 'plate' => 'EL'],
        ['city' => 'Lingen (Ems)', 'postal_code' => '49808', 'area_code' => '0591', 'plate' => 'EL'],
        ['city' => 'Haselünne', 'postal_code' => '49740', 'area_code' => '05961', 'plate' => 'EL'],
        ['city' => 'Papenburg', 'postal_code' => '26871', 'area_code' => '04961', 'plate' => 'EL'],
        ['city' => 'Sögel', 'postal_code' => '49751', 'area_code' => '05952', 'plate' => 'EL'],
        ['city' => 'Twist', 'postal_code' => '49767', 'area_code' => '05936', 'plate' => 'EL'],
        ['city' => 'Geeste', 'postal_code' => '49744', 'area_code' => '05937', 'plate' => 'EL'],
        ['city' => 'Nordhorn', 'postal_code' => '48529', 'area_code' => '05921', 'plate' => 'NOH'],
        ['city' => 'Cloppenburg', 'postal_code' => '49661', 'area_code' => '04471', 'plate' => 'CLP'],
        ['city' => 'Osnabrück', 'postal_code' => '49074', 'area_code' => '0541', 'plate' => 'OS'],
        ['city' => 'Leer', 'postal_code' => '26789', 'area_code' => '0491', 'plate' => 'LER'],
    ];

    /** @var list<string> */
    public const MOBILE_PREFIXES = ['0151', '0152', '0157', '0160', '0162', '0170', '0171', '0172', '0173', '0176'];

    /** @var list<string> */
    public const BUSINESS_SUFFIXES = [
        'Logistik GmbH', 'Bau GmbH & Co. KG', 'Elektrotechnik GmbH', 'Garten- und Landschaftsbau',
        'Haustechnik GmbH', 'Pflegedienst GmbH', 'Transporte e.K.', 'Landhandel GmbH',
        'Malerbetrieb', 'Dachdeckerei GmbH',
    ];

    /**
     * brand => list of [model, variant, hsn, tsn, fuel, kw, vin prefix, oil spec, tire size]
     *
     * @var array<string, list<array{0: string, 1: string, 2: string, 3: string, 4: string, 5: int, 6: string, 7: string, 8: string}>>
     */
    public const VEHICLES = [
        'Volkswagen' => [
            ['Golf VIII', '2.0 TDI', '0603', 'CJZ', 'Diesel', 110, 'WVWZZZCDZ', 'VW 507 00 0W-30', '225/45 R17'],
            ['Golf VII', '1.5 TSI', '0603', 'BWG', 'Benzin', 96, 'WVWZZZAUZ', 'VW 508 00 0W-20', '205/55 R16'],
            ['Passat Variant', '2.0 TDI', '0603', 'CFP', 'Diesel', 140, 'WVWZZZ3CZ', 'VW 507 00 5W-30', '235/45 R18'],
            ['Tiguan', '1.5 TSI', '0603', 'CMR', 'Benzin', 110, 'WVGZZZ5NZ', 'VW 508 00 0W-20', '215/65 R17'],
            ['Polo', '1.0 TSI', '0603', 'BRG', 'Benzin', 70, 'WVWZZZAWZ', 'VW 508 00 0W-20', '185/65 R15'],
            ['ID.3', 'Pro', '0603', 'CPN', 'Elektro', 150, 'WVWZZZE1Z', '-', '215/55 R18'],
            ['Caddy', '2.0 TDI', '0603', 'CCK', 'Diesel', 75, 'WV1ZZZSKZ', 'VW 507 00 5W-30', '205/60 R16'],
        ],
        'BMW' => [
            ['320d Touring', 'xDrive', '0005', 'CRT', 'Diesel', 140, 'WBA8K310Z', 'BMW LL-04 5W-30', '225/50 R17'],
            ['118i', 'Advantage', '0005', 'CSE', 'Benzin', 103, 'WBA7K110Z', 'BMW LL-17 FE+ 0W-20', '205/55 R16'],
            ['X1', 'sDrive18d', '0005', 'CMV', 'Diesel', 110, 'WBA71AA0Z', 'BMW LL-04 5W-30', '225/55 R17'],
            ['520d', 'Limousine', '0005', 'CQB', 'Diesel', 140, 'WBAJA510Z', 'BMW LL-04 5W-30', '245/45 R18'],
        ],
        'Mercedes-Benz' => [
            ['C 220 d', 'T-Modell', '1313', 'KDT', 'Diesel', 147, 'WDD2052141', 'MB 229.52 5W-30', '225/50 R17'],
            ['A 180', 'Kompaktlimousine', '1313', 'KCK', 'Benzin', 100, 'WDD1770841', 'MB 229.71 0W-20', '205/60 R16'],
            ['Sprinter', '316 CDI', '1313', 'HYA', 'Diesel', 120, 'WDB9066331', 'MB 229.52 5W-30', '235/65 R16C'],
            ['Vito', '114 CDI', '1313', 'HWD', 'Diesel', 100, 'WDF4476031', 'MB 229.52 5W-30', '225/55 R17C'],
        ],
        'Audi' => [
            ['A3 Sportback', '35 TFSI', '0588', 'BRM', 'Benzin', 110, 'WAUZZZGYZ', 'VW 508 00 0W-20', '225/45 R17'],
            ['A4 Avant', '40 TDI', '0588', 'BPM', 'Diesel', 150, 'WAUZZZF4Z', 'VW 507 00 5W-30', '245/40 R18'],
            ['Q3', '35 TDI', '0588', 'BXT', 'Diesel', 110, 'WAUZZZF3Z', 'VW 507 00 5W-30', '235/55 R18'],
        ],
        'Opel' => [
            ['Corsa F', '1.2', '0035', 'BKP', 'Benzin', 74, 'W0V0UHNSZ', 'Dexos2 0W-30', '195/55 R16'],
            ['Astra K Sports Tourer', '1.5 Diesel', '0035', 'BJU', 'Diesel', 90, 'W0VBD8EKZ', 'Dexos2 5W-30', '205/55 R16'],
            ['Mokka', 'Elegance', '0035', 'CEZ', 'Benzin', 96, 'VXKUKZKXZ', 'Dexos2 0W-30', '215/55 R18'],
        ],
        'Ford' => [
            ['Focus Turnier', '1.0 EcoBoost', '8566', 'BHJ', 'Benzin', 92, 'WF0NXXGCZ', 'WSS-M2C948-B 5W-20', '205/55 R16'],
            ['Fiesta', '1.0 EcoBoost', '8566', 'BIY', 'Benzin', 74, 'WF0DXXGAZ', 'WSS-M2C948-B 5W-20', '195/55 R16'],
            ['Transit Custom', '2.0 TDCi', '8566', 'BKN', 'Diesel', 96, 'WF0YXXTTZ', 'WSS-M2C950-A 0W-30', '215/65 R16C'],
            ['Kuga', '2.5 PHEV', '8566', 'CBX', 'Hybrid', 165, 'WF0FXXWPZ', 'WSS-M2C947-B1 0W-20', '225/60 R18'],
        ],
        'Škoda' => [
            ['Octavia Combi', '2.0 TDI', '8004', 'BGX', 'Diesel', 110, 'TMBJJ7NXZ', 'VW 507 00 5W-30', '205/55 R16'],
            ['Fabia', '1.0 TSI', '8004', 'BMP', 'Benzin', 70, 'TMBEP6NJZ', 'VW 508 00 0W-20', '185/60 R15'],
            ['Enyaq', 'iV 80', '8004', 'CAT', 'Elektro', 150, 'TMBJC7NYZ', '-', '235/55 R19'],
        ],
        'Toyota' => [
            ['Corolla Touring Sports', '1.8 Hybrid', '5013', 'ACH', 'Hybrid', 90, 'SB1Z93BEZ', 'Toyota 0W-16', '205/55 R16'],
            ['Yaris', '1.5 Hybrid', '5013', 'ADZ', 'Hybrid', 68, 'VNKKBAC3Z', 'Toyota 0W-16', '185/65 R15'],
        ],
        'Renault' => [
            ['Clio V', 'TCe 90', '3001', 'AXL', 'Benzin', 67, 'VF1RJA00Z', 'RN17 5W-30', '195/55 R16'],
            ['Kangoo', 'Blue dCi 95', '3001', 'AWX', 'Diesel', 70, 'VF1FW000Z', 'RN17 5W-30', '205/60 R16'],
        ],
        'Hyundai' => [
            ['i30 Kombi', '1.5 T-GDI', '8252', 'BDA', 'Benzin', 117, 'TMAH381AZ', 'ACEA C5 0W-20', '205/55 R16'],
            ['Tucson', '1.6 CRDi', '8252', 'BLP', 'Diesel', 100, 'TMAJ381AZ', 'ACEA C2 5W-30', '235/60 R18'],
        ],
    ];

    /** @var list<string> */
    public const COLORS = [
        'Schwarz Metallic', 'Silber Metallic', 'Weiß', 'Grau Metallic', 'Blau Metallic', 'Rot',
        'Dunkelgrün', 'Anthrazit', 'Weiß Perleffekt', 'Dunkelblau Metallic', 'Rot Metallic', 'Hellblau',
    ];

    /**
     * Job templates. Each line: [type, title, qty, unit, unit price cents].
     *
     * @var list<array{key: string, title: string, service_type: string|null, lines: list<array{0: string, 1: string, 2: float|int, 3: string, 4: int}>}>
     */
    public const JOBS = [
        ['key' => 'inspection', 'title' => 'Inspektion nach Herstellervorgabe', 'service_type' => 'inspection', 'lines' => [
            ['labor', 'Inspektion nach Herstellervorgabe', 2.2, 'Std', 11900],
            ['part', 'Motoröl 5,0 l', 5.0, 'l', 1690],
            ['part', 'Ölfilter', 1, 'Stk', 1490],
            ['part', 'Innenraumfilter (Pollenfilter)', 1, 'Stk', 2890],
            ['fee', 'Altöl-Entsorgung und Kleinmaterial', 1, 'psch', 1450],
        ]],
        ['key' => 'oil', 'title' => 'Ölwechsel inkl. Filter', 'service_type' => 'oil_change', 'lines' => [
            ['labor', 'Motoröl und Ölfilter wechseln', 0.6, 'Std', 11900],
            ['part', 'Motoröl 4,5 l', 4.5, 'l', 1690],
            ['part', 'Ölfilter', 1, 'Stk', 1490],
            ['part', 'Ölablassschraube Dichtring', 1, 'Stk', 190],
            ['fee', 'Altöl-Entsorgung', 1, 'psch', 650],
        ]],
        ['key' => 'brakes', 'title' => 'Bremsscheiben und -beläge vorne erneuern', 'service_type' => 'brake_service', 'lines' => [
            ['labor', 'Bremsscheiben und -beläge VA erneuern', 1.6, 'Std', 11900],
            ['part', 'Bremsscheibe vorne', 2, 'Stk', 6490],
            ['part', 'Bremsbelagsatz vorne', 1, 'Satz', 7890],
            ['part', 'Bremsenreiniger', 1, 'Stk', 690],
        ]],
        ['key' => 'hu', 'title' => 'HU/AU inkl. Vorabprüfung', 'service_type' => 'hu_au', 'lines' => [
            ['labor', 'Vorabprüfung HU/AU', 0.5, 'Std', 11900],
            ['fee', 'Hauptuntersuchung (Prüforganisation)', 1, 'psch', 13950],
            ['fee', 'Abgasuntersuchung', 1, 'psch', 4200],
        ]],
        ['key' => 'tires', 'title' => 'Räderwechsel Sommer/Winter', 'service_type' => 'tire_change', 'lines' => [
            ['labor', 'Kompletträder umstecken und Luftdruck prüfen', 0.5, 'Std', 11900],
            ['fee', 'Auswuchten 4 Räder', 1, 'psch', 3600],
            ['part', 'Ventile erneuern', 4, 'Stk', 350],
        ]],
        ['key' => 'ac', 'title' => 'Klimaservice', 'service_type' => 'ac_service', 'lines' => [
            ['labor', 'Klimaanlage warten und befüllen', 0.8, 'Std', 11900],
            ['part', 'Kältemittel R1234yf', 450, 'g', 22],
            ['part', 'Klimadesinfektion', 1, 'Stk', 2490],
        ]],
        ['key' => 'battery', 'title' => 'Batterie prüfen und erneuern', 'service_type' => 'battery', 'lines' => [
            ['labor', 'Batterie testen, tauschen, Steuergerät anlernen', 0.7, 'Std', 11900],
            ['part', 'Starterbatterie AGM 70 Ah', 1, 'Stk', 18900],
            ['fee', 'Altbatterie-Pfand', 1, 'psch', 750],
        ]],
        ['key' => 'timing', 'title' => 'Zahnriemen inkl. Wasserpumpe erneuern', 'service_type' => null, 'lines' => [
            ['labor', 'Zahnriemen und Wasserpumpe erneuern', 4.5, 'Std', 11900],
            ['part', 'Zahnriemensatz mit Wasserpumpe', 1, 'Satz', 32900],
            ['part', 'Kühlmittel G13 3 l', 3, 'l', 990],
        ]],
        ['key' => 'diagnosis', 'title' => 'Fehlerdiagnose Motorkontrollleuchte', 'service_type' => null, 'lines' => [
            ['labor', 'Fehlerspeicher auslesen und Diagnose', 1.0, 'Std', 11900],
            ['part', 'Lambdasonde', 1, 'Stk', 13900],
        ]],
        ['key' => 'exhaust', 'title' => 'Auspuffanlage instandsetzen', 'service_type' => null, 'lines' => [
            ['labor', 'Mittelschalldämpfer erneuern', 1.2, 'Std', 11900],
            ['part', 'Mittelschalldämpfer', 1, 'Stk', 18400],
            ['part', 'Montagesatz Abgasanlage', 1, 'Satz', 2900],
        ]],
        ['key' => 'shocks', 'title' => 'Stoßdämpfer hinten erneuern', 'service_type' => null, 'lines' => [
            ['labor', 'Stoßdämpfer HA erneuern, Achsvermessung', 2.0, 'Std', 11900],
            ['part', 'Stoßdämpfer hinten', 2, 'Stk', 8900],
            ['fee', 'Achsvermessung', 1, 'psch', 8900],
        ]],
        ['key' => 'clutch', 'title' => 'Kupplung erneuern', 'service_type' => null, 'lines' => [
            ['labor', 'Kupplungssatz erneuern', 5.5, 'Std', 11900],
            ['part', 'Kupplungssatz mit Ausrücklager', 1, 'Satz', 38900],
            ['part', 'Getriebeöl 2 l', 2, 'l', 1890],
        ]],
    ];

    /** @var list<string|null> */
    public const CUSTOMER_WISHES = [
        'Bitte Wischerblätter mit prüfen.',
        'Quietschgeräusch beim Bremsen.',
        'Kontrollleuchte leuchtet seit gestern.',
        'Fahrzeug zieht leicht nach rechts.',
        'Bitte vor Arbeiten über 300 € anrufen.',
        'Ersatzwagen gewünscht.',
        'Klimaanlage kühlt kaum noch.',
        'Rasselgeräusch beim Kaltstart.',
        null,
        null,
    ];
}
