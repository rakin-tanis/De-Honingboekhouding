<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <title>Honingboekhouding – Rapportage</title>
</head>
<body>
    <h1>Rapportage</h1>

    <label>Jaar: <select id="year"></select></label>
    <p id="status">Laden…</p>

    <h2>Totale opbrengst per bijenstand per jaar</h2>
    <table id="yield"><thead><tr><th>Jaar</th><th>Bijenstand</th><th>Opbrengst (kg)</th></tr></thead><tbody></tbody></table>

    <h2>De top 5 best presterende volken van <span class="year-label"></span></h2>
    <table id="top"><thead><tr><th>Lid</th><th>Volk</th><th>Oogsten</th><th>Opbrengst (kg)</th></tr></thead><tbody></tbody></table>

    <h2>Leden die dit seizoen nog niets hebben aangeleverd(<span class="year-label"></span>)</h2>
    <ul id="missing"></ul>

    <script>
        const kg = new Intl.NumberFormat('nl-NL', { minimumFractionDigits: 1, maximumFractionDigits: 1 });

        function fillTable(id, rows) {
            const tbody = document.querySelector(`#${id} tbody`);
            tbody.replaceChildren();
            for (const cells of rows) {
                const tr = tbody.insertRow();
                for (const value of cells) {
                    tr.insertCell().textContent = value; 
                }
            }
        }

        async function load(year) {
            const status = document.getElementById('status');
            status.textContent = 'Laden…';

            try {
                const url = year ? `/api/reports?year=${encodeURIComponent(year)}` : '/api/reports';
                const res = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                const data = await res.json();

                const select = document.getElementById('year');
                if (select.options.length === 0) {
                    for (const year of data.available_years) select.add(new Option(year, year));
                }
                select.value = data.year ?? '';
                document.querySelectorAll('.year-label').forEach(el => el.textContent = data.year ?? '-');

                console.log(data);
                fillTable('yield', data.yield_per_apiary_per_year.map(r =>
                    [r.year, r.apiary, kg.format(r.total_grams / 1000)]));

                fillTable('top', data.top_colonies.map(r =>
                    [r.member, r.colony, r.harvests, kg.format(r.total_grams / 1000)]));

                const ul = document.getElementById('missing');
                ul.replaceChildren();
                if (data.members_without_harvests.length === 0) {
                    ul.insertAdjacentHTML('beforeend', '<li><em>Alle leden hebben aangeleverd.</em></li>');
                } else {
                    for (const name of data.members_without_harvests) {
                        ul.appendChild(document.createElement('li')).textContent = name;
                    }
                }

                status.textContent = data.year ? '' : 'Nog geen gegevens. Importeer eerst CSV-bestanden.';
            } catch (e) {
                status.textContent = `Fout bij laden: ${e.message}`;
            }
        }

        document.getElementById('year').addEventListener('change', e => load(e.target.value));
        load();
    </script>
</body>
</html>