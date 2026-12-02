<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>CSV Upload & Analytics</title>

    <style>
        /* Universal reset for consistent spacing and box sizing */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f4f6f9;
            min-height: 100vh;
            padding: 50px 20px;
        }

        .container {
            max-width: 900px;
            margin: auto;
        }

        .upload-container,
        .table-container,
        .chart-container {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
            margin-bottom: 25px;
        }

        h2 {
            margin-bottom: 10px;
            color: #222;
        }

        h3 {
            margin-bottom: 12px;
            color: #2d3748;
            font-size: 16px;
        }

        .subtitle {
            color: #777;
            margin-bottom: 25px;
        }

        .drop-area {
            border: 2px dashed #a0aec0;
            border-radius: 12px;
            padding: 40px 20px;
            text-align: center;
            cursor: pointer;
            transition: 0.3s;
        }

        .drop-area:hover,
        .drop-area.active {
            border-color: #3182ce;
            background: #ebf8ff;
        }

        .upload-icon {
            font-size: 45px;
            margin-bottom: 15px;
        }

        .browse {
            color: #3182ce;
            font-weight: bold;
        }

        #fileInput {
            display: none;
        }

        .file-info {
            margin-top: 20px;
            padding: 15px;
            background: #f0fff4;
            border-radius: 8px;
            display: none;
            color: #276749;
        }

        .upload-btn {
            width: 100%;
            margin-top: 20px;
            padding: 14px;
            background: #3182ce;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 15px;
        }

        .upload-btn:disabled {
            background: #a0aec0;
            cursor: not-allowed;
        }

        .error {
            color: #e53e3e;
            margin-top: 15px;
        }

        /* Single scrollable div so long CSV previews stay compact on the page */
        .table-scroll-box {
            max-height: 350px;
            overflow: auto;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            margin-top: 15px;
        }

        .table-scroll-box table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 0;
        }

        /* Pin column headers at the top while scrolling inside the table div */
        .table-scroll-box thead th {
            position: sticky;
            top: 0;
            z-index: 2;
        }

        th, td {
            padding: 10px 13px;
            border-bottom: 1px solid #eee;
            text-align: left;
            white-space: nowrap;
        }

        th {
            background: #3182ce;
            color: white;
        }

        tr:hover {
            background: #f7fafc;
        }

        .record-count {
            color: #3182ce;
            font-weight: bold;
        }

        .charts-grid {
            display: grid;
            gap: 28px;
            margin-top: 15px;
        }
    </style>
</head>

<body>

<div class="container">

    <!-- UPLOAD SECTION -->
    <div class="upload-container">
        <h2>Upload CSV File</h2>
        <p class="subtitle">Drag and drop your CSV file below.</p>

        <form action="{{ route('csv.upload') }}"
              method="POST"
              enctype="multipart/form-data">
            @csrf

            <div class="drop-area" id="dropArea">
                <div class="upload-icon">📂</div>
                <p>Drag and drop your CSV file here</p>
                <br>
                <p>or <span class="browse">Browse Files</span></p>
                <br>
                <small>Supported format: .csv</small>

                <input type="file"
                       name="csv_file"
                       id="fileInput"
                       accept=".csv,text/csv">
            </div>

            <div class="file-info" id="fileInfo"></div>

            @error('csv_file')
                <p class="error">{{ $message }}</p>
            @enderror

            <button type="submit"
                    class="upload-btn"
                    id="uploadBtn"
                    disabled>
                Upload CSV
            </button>
        </form>
    </div>

    <!-- CSV DATA TABLE (single scrollable div) -->
    @if(!empty($data))
        <div class="table-container">
            <h2>CSV Data Preview</h2>
            <p class="subtitle">
                Total Records:
                <span class="record-count">{{ count($data) }}</span>
            </p>

            <div class="table-scroll-box">
                <table>
                    <thead>
                        <tr>
                            @foreach(array_keys($data[0]) as $header)
                                <th>{{ $header }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($data as $row)
                            <tr>
                                @foreach($row as $value)
                                    <td>{{ $value }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- DAILY LEADER GRAPHS BY TECHNOLOGY -->
    @if(!empty($charts))
        <div class="chart-container">
            <h2>Daily Leader by Technology Consistency</h2>
            <p class="subtitle">Highest line on each date shows the leading provider for that technology.</p>

            <div class="charts-grid">
                @foreach(['cellular' => 'Cellular Leader by Day', 'lte' => 'LTE Leader by Day', '5g' => '5G Leader by Day'] as $techKey => $title)
                    <div>
                        <h3>{{ $title }}</h3>
                        <canvas id="chart-{{ $techKey }}"></canvas>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- DAILY GOOD SAMPLE (LINE) VS. BAD SAMPLE (BAR) GRAPH -->
    @if(!empty($sampleChart) && !empty($sampleChart['labels']))
        <div class="chart-container">
            <h2>Daily Good Sample vs. Bad Sample</h2>
            <p class="subtitle">Daily Good Sample (line) compared against daily Bad Sample (bar) across dates.</p>

            <canvas id="dailySampleChart"></canvas>
        </div>
    @endif

</div>

{{-- Load Chart.js once if either chart group is present --}}
@if(!empty($charts) || (!empty($sampleChart) && !empty($sampleChart['labels'])))
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
@endif

@if(!empty($charts))
    <script>
        // Convert PHP $charts array into a JS object
        const chartsData = @json($charts);

        // Build one line chart per technology ('cellular', 'lte', '5g')
        Object.entries(chartsData).forEach(([tech, payload]) => {
            const ctx = document.getElementById(`chart-${tech}`);
            if (!ctx) return;

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: payload.labels, // X-axis: dates
                    datasets: payload.datasets.map((ds) => ({
                        label: ds.label,     // Provider: Smart, Globe, DITO
                        data: ds.data,       // Y-axis: Consistency (%)
                        spanGaps: false,     // Don't connect across missing dates (null)
                        tension: 0.25        // Smooth line curve
                    }))
                },
                options: {
                    responsive: true,
                    aspectRatio: 2.2,        // Gives taller vertical room than Chart.js default (2)
                    interaction: {
                        mode: 'index',       // Show all 3 providers for the hovered date
                        intersect: false
                    },
                    plugins: {
                        tooltip: {
                            callbacks: {
                                // Show who is leading on the hovered date
                                afterBody: (items) => {
                                    const valid = items.filter((item) => item.parsed.y !== null);
                                    if (!valid.length) return 'Leader: No data';

                                    valid.sort((a, b) => b.parsed.y - a.parsed.y);
                                    const top = valid[0];

                                    return `Leader: ${top.dataset.label} (${top.parsed.y}%)`;
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            suggestedMin: 60,        // Keeps consistency differences readable
                            suggestedMax: 100,
                            title: {
                                display: true,
                                text: 'Consistency (%)'
                            }
                        }
                    }
                }
            });
        });
    </script>
@endif

@if(!empty($sampleChart) && !empty($sampleChart['labels']))
    <script>
        // Convert PHP $sampleChart array into a JS object
        const samplePayload = @json($sampleChart);
        const sampleCtx = document.getElementById('dailySampleChart');

        if (sampleCtx) {
            // Pull Good Sample (index 0) and Bad Sample (index 1) from $sampleChart
            const goodDataset = samplePayload.datasets[0] || { label: 'Good Sample', data: [] };
            const badDataset  = samplePayload.datasets[1] || { label: 'Bad Sample', data: [] };

            new Chart(sampleCtx, {
                type: 'bar', // Base type is bar; Good Sample overrides its own type to 'line'
                data: {
                    labels: samplePayload.labels, // X-axis: dates
                    datasets: [
                        {
                            type: 'bar', // Render Bad Sample as bars
                            label: badDataset.label,
                            data: badDataset.data,
                            yAxisID: 'yBad', // Right Y-axis so smaller bad counts remain visible
                            backgroundColor: 'rgba(229, 62, 62, 0.75)',
                            borderColor: '#c53030',
                            borderWidth: 1,
                            borderRadius: 4,
                            order: 2 // Draw bars behind the line
                        },
                        {
                            type: 'line', // Render Good Sample as a line
                            label: goodDataset.label,
                            data: goodDataset.data,
                            yAxisID: 'y', // Left Y-axis for Good Sample counts
                            borderColor: '#2f855a',
                            backgroundColor: '#2f855a',
                            pointBackgroundColor: '#2f855a',
                            pointRadius: 4,
                            borderWidth: 2.5,
                            tension: 0.25, // Smooth line curve
                            fill: false,
                            order: 1 // Draw line on top of bars
                        }
                    ]
                },
                options: {
                    responsive: true,
                    aspectRatio: 2.2, // Taller vertical chart area
                    interaction: {
                        mode: 'index', // Hovering a date shows both Good Sample and Bad Sample
                        intersect: false
                    },
                    scales: {
                        y: {
                            type: 'linear',
                            position: 'left',
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Good Sample Count'
                            }
                        },
                        yBad: {
                            type: 'linear',
                            position: 'right',
                            beginAtZero: true,
                            grid: {
                                drawOnChartArea: false // Avoid overlapping gridlines between left and right axes
                            },
                            title: {
                                display: true,
                                text: 'Bad Sample Count'
                            }
                        }
                    }
                }
            });
        }
    </script>
@endif

<script>
    const dropArea = document.getElementById('dropArea');
    const fileInput = document.getElementById('fileInput');
    const fileInfo = document.getElementById('fileInfo');
    const uploadBtn = document.getElementById('uploadBtn');

    // Open file picker when clicking drop area
    dropArea.addEventListener('click', () => fileInput.click());

    // Handle file chosen via file picker
    fileInput.addEventListener('change', (e) => handleFile(e.target.files[0]));

    // Highlight drop area when dragging a file over it
    dropArea.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropArea.classList.add('active');
    });

    // Remove highlight when dragging leaves
    dropArea.addEventListener('dragleave', () => dropArea.classList.remove('active'));

    // Attach dropped file to fileInput and validate it
    dropArea.addEventListener('drop', (e) => {
        e.preventDefault();
        dropArea.classList.remove('active');

        const file = e.dataTransfer.files[0];
        if (!file) return;

        const transfer = new DataTransfer();
        transfer.items.add(file);
        fileInput.files = transfer.files;

        handleFile(file);
    });

    // Validate .csv extension and enable Upload button
    function handleFile(file) {
        if (!file) return;

        if (!file.name.toLowerCase().endsWith('.csv')) {
            alert('Please select a CSV file.');
            fileInput.value = '';
            uploadBtn.disabled = true;
            fileInfo.style.display = 'none';
            return;
        }

        fileInfo.style.display = 'block';
        fileInfo.textContent = `Selected File: ${file.name} | Size: ${(file.size / 1024).toFixed(2)} KB`;
        uploadBtn.disabled = false;
    }
</script>

</body>
</html>