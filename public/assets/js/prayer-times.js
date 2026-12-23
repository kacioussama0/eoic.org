// Prayer times for any country, city or position. Data: aladhan.com
(() => {
    const root = document.getElementById('prayers');
    if (!root) return;

    // Default city for each country: its capital, except Switzerland (the organisation is in Geneva).
    const cities = Object.fromEntries((
        'AF Kabul|AL Tirana|DZ Algiers|AD Andorra la Vella|AO Luanda|AG Saint John\'s|AR Buenos Aires|AM Yerevan|AU Canberra|AT Vienna|AZ Baku|BS Nassau|BH Manama|BD Dhaka|BB Bridgetown|BY Minsk|BE Brussels|BZ Belmopan|BJ Porto-Novo|BT Thimphu|BO La Paz|BA Sarajevo|BW Gaborone|BR Brasilia|BN Bandar Seri Begawan|BG Sofia|BF Ouagadougou|BI Gitega|CV Praia|KH Phnom Penh|CM Yaounde|CA Ottawa|CF Bangui|TD N\'Djamena|CL Santiago|CN Beijing|CO Bogota|KM Moroni|CG Brazzaville|CD Kinshasa|CR San Jose|CI Abidjan|HR Zagreb|CU Havana|CY Nicosia|CZ Prague|DK Copenhagen|DJ Djibouti|DM Roseau|DO Santo Domingo|EC Quito|EG Cairo|SV San Salvador|GQ Malabo|ER Asmara|EE Tallinn|SZ Mbabane|ET Addis Ababa|FJ Suva|FI Helsinki|FR Paris|GA Libreville|GM Banjul|GE Tbilisi|DE Berlin|GH Accra|GR Athens|GD Saint George\'s|GT Guatemala City|GN Conakry|GW Bissau|GY Georgetown|HT Port-au-Prince|HN Tegucigalpa|HK Hong Kong|HU Budapest|IS Reykjavik|IN New Delhi|ID Jakarta|IR Tehran|IQ Baghdad|IE Dublin|IT Rome|JM Kingston|JP Tokyo|JO Amman|KZ Astana|KE Nairobi|KI Tarawa|KP Pyongyang|KR Seoul|XK Pristina|KW Kuwait City|KG Bishkek|LA Vientiane|LV Riga|LB Beirut|LS Maseru|LR Monrovia|LY Tripoli|LI Vaduz|LT Vilnius|LU Luxembourg|MG Antananarivo|MW Lilongwe|MY Kuala Lumpur|MV Male|ML Bamako|MT Valletta|MH Majuro|MR Nouakchott|MU Port Louis|MX Mexico City|FM Palikir|MD Chisinau|MC Monaco|MN Ulaanbaatar|ME Podgorica|MA Rabat|MZ Maputo|MM Naypyidaw|NA Windhoek|NR Yaren|NP Kathmandu|NL Amsterdam|NZ Wellington|NI Managua|NE Niamey|NG Abuja|MK Skopje|NO Oslo|OM Muscat|PK Islamabad|PW Ngerulmud|PS Jerusalem|PA Panama City|PG Port Moresby|PY Asuncion|PE Lima|PH Manila|PL Warsaw|PT Lisbon|QA Doha|RO Bucharest|RU Moscow|RW Kigali|KN Basseterre|LC Castries|VC Kingstown|WS Apia|SM San Marino|ST Sao Tome|SA Mecca|SN Dakar|RS Belgrade|SC Victoria|SL Freetown|SG Singapore|SK Bratislava|SI Ljubljana|SB Honiara|SO Mogadishu|ZA Pretoria|SS Juba|ES Madrid|LK Colombo|SD Khartoum|SR Paramaribo|SE Stockholm|CH Geneva|SY Damascus|TW Taipei|TJ Dushanbe|TZ Dodoma|TH Bangkok|TL Dili|TG Lome|TO Nuku\'alofa|TT Port of Spain|TN Tunis|TR Ankara|TM Ashgabat|TV Funafuti|UG Kampala|UA Kyiv|AE Abu Dhabi|GB London|US Washington|UY Montevideo|UZ Tashkent|VU Port Vila|VA Vatican City|VE Caracas|VN Hanoi|YE Sanaa|ZM Lusaka|ZW Harare'
    ).split('|').map(entry => [entry.slice(0, 2), entry.slice(3)]));

    const text = JSON.parse(root.dataset.text);
    const locale = { ar: 'ar-DZ', fr: 'fr-CH' }[root.dataset.locale] ?? 'en-GB';
    const find = name => root.querySelector(`[data-${name}]`);
    const form = root.querySelector('form');
    const countryNames = new Intl.DisplayNames([root.dataset.locale], { type: 'region' });
    const home = { country: 'CH', city: 'Geneva' };
    const storageKey = 'prayer-place';

    let place = home, zone, day, times, tomorrowFajr, request = 0;

    try {
        const saved = JSON.parse(localStorage.getItem(storageKey));
        if (saved && (cities[saved.country] || Number.isFinite(saved.latitude))) place = saved;
    } catch { /* Storage is blocked: the choice simply isn't remembered. */ }

    const minutes = time => time.split(':')[0] * 60 + +time.split(':')[1];
    const unit = (value, unit) => new Intl.NumberFormat(locale, { style: 'unit', unit, unitDisplay: 'short' }).format(value);

    // Date and time at the chosen place, wherever the visitor is.
    const clock = timeZone => {
        const parts = Object.fromEntries(new Intl.DateTimeFormat('en-GB', {
            timeZone, hourCycle: 'h23', year: 'numeric', month: 'numeric', day: 'numeric', hour: 'numeric', minute: 'numeric',
        }).formatToParts(new Date()).map(part => [part.type, +part.value]));
        return { ...parts, minutes: parts.hour * 60 + parts.minute };
    };

    const placeName = () => {
        if (!place.country) return text.mine;
        const country = countryNames.of(place.country);
        const city = place.country === home.country && place.city === home.city ? text.geneva : place.city;
        if (place.country !== home.country && city === cities[place.country]) return country;
        return city === country ? country : `${city}، ${country}`.replace('،', root.dataset.locale === 'ar' ? '،' : ',');
    };

    async function month({ year, month }, swiss) {
        const query = new URLSearchParams(place.country
            ? { city: place.city, country: place.country }
            : { latitude: place.latitude, longitude: place.longitude });
        // Switzerland keeps the calculation method the site has always used; elsewhere the service picks the local authority.
        if (swiss) query.set('method', 1);
        const response = await fetch(`https://api.aladhan.com/v1/${place.country ? 'calendarByCity' : 'calendar'}/${year}/${month}?${query}`);
        if (!response.ok) throw new Error(response.status);
        return (await response.json()).data;
    }

    async function load() {
        const id = ++request;
        let swiss = place.country === home.country;
        let now = clock(swiss ? 'Europe/Zurich' : undefined);
        let data = await month(now, swiss);
        const timeZone = data[0].meta.timezone;
        const there = clock(timeZone);

        if (there.month !== now.month || (!swiss && timeZone === 'Europe/Zurich')) {
            data = await month(there, swiss || timeZone === 'Europe/Zurich');
        }
        if (id !== request) return; // The visitor picked another place meanwhile.

        const time = (entry, name) => entry.timings[name].slice(0, 5);
        const today = data[there.day - 1];
        zone = timeZone;
        day = there.day;
        times = {};
        root.querySelectorAll('[data-prayer]').forEach(row => {
            times[row.dataset.prayer] = row.querySelector('time').textContent = time(today, row.dataset.prayer);
        });
        // On the last day of the month, today's Fajr is within a minute or two of tomorrow's.
        tomorrowFajr = time(data[there.day] ?? today, 'Fajr');

        const hijri = today.date.hijri;
        find('gregorian').textContent = new Intl.DateTimeFormat(locale, { timeZone: zone, weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(new Date());
        find('hijri').textContent = `${+hijri.day} ${hijri.month[root.dataset.locale === 'ar' ? 'ar' : 'en']} ${hijri.year}`;
        find('place').textContent = placeName();
        find('error').hidden = true;
        show();
    }

    function show() {
        const now = clock(zone);
        const next = Object.keys(times).find(name => name !== 'Sunrise' && minutes(times[name]) > now.minutes);
        const row = root.querySelector(`[data-prayer=${next ?? 'Fajr'}]`);
        const left = next ? minutes(times[next]) - now.minutes : 1440 - now.minutes + minutes(tomorrowFajr);

        root.querySelectorAll('[data-prayer]').forEach(item => item.classList.toggle('is-next', item === row));
        find('next-name').textContent = `${row.querySelector('span').textContent} ${next ? times[next] : tomorrowFajr}`;
        find('next-countdown').textContent = text.in.replace(':time', [left >= 60 && unit(Math.floor(left / 60), 'hour'), left % 60 && unit(left % 60, 'minute')].filter(Boolean).join(' '));
        find('next').hidden = false;
    }

    const fail = message => {
        find('error').textContent = message;
        find('error').hidden = false;
    };

    async function choose(newPlace) {
        const previous = place;
        place = newPlace;
        root.setAttribute('aria-busy', 'true');
        try {
            await load();
            try { localStorage.setItem(storageKey, JSON.stringify(place)); } catch { /* Not remembered. */ }
            bootstrap.Collapse.getOrCreateInstance(document.getElementById('prayers-place'), { toggle: false }).hide();
        } catch {
            place = previous;
            fail(text.notFound);
        } finally {
            root.removeAttribute('aria-busy');
        }
    }

    const select = form.elements.country;
    Object.keys(cities)
        .map(code => [code, countryNames.of(code)])
        .sort((a, b) => a[1].localeCompare(b[1], root.dataset.locale))
        .forEach(([code, name]) => select.add(new Option(name, code)));

    const suggestCity = () => form.elements.city.placeholder = cities[select.value];
    select.value = place.country ?? home.country;
    form.elements.city.value = place.country && place.city !== cities[place.country] ? place.city : '';
    suggestCity();

    select.addEventListener('change', () => { form.elements.city.value = ''; suggestCity(); });
    form.addEventListener('submit', event => {
        event.preventDefault();
        choose({ country: select.value, city: form.elements.city.value.trim() || cities[select.value] });
    });

    find('locate').addEventListener('click', () => {
        if (!navigator.geolocation) return fail(text.noPosition);
        navigator.geolocation.getCurrentPosition(
            // Two decimals (about 1 km) are enough for prayer times and share less about the visitor.
            ({ coords }) => choose({ latitude: +coords.latitude.toFixed(2), longitude: +coords.longitude.toFixed(2) }),
            () => fail(text.noPosition),
            { timeout: 10000, maximumAge: 3600000 },
        );
    });

    const refresh = () => {
        if (times && clock(zone).day === day) return show();
        load().catch(() => { if (!times) fail(text.error); });
    };

    refresh();
    setInterval(refresh, 30000);
})();
