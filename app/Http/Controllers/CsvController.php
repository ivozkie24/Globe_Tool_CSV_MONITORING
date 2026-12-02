<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class CsvController extends Controller
{
    public function uploadCsv(Request $request)
    {
        // Validate the uploaded file is present, is a CSV/TXT, and is <= 5MB (5120 KB)
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        // Get the temporary file path on the server and open it for reading
        $path = $request->file('csv_file')->getRealPath();
        $handle = $path ? fopen($path, 'r') : false;

        if ($handle === false) {
            return back()->withErrors(['csv_file' => 'Unable to open the uploaded CSV file.']);
        }

        // Read the header row first so we know the CSV isn't empty
        $headers = fgetcsv($handle);

        if ($headers === false || $headers === [null]) {
            fclose($handle);
            return back()->withErrors(['csv_file' => 'The CSV file is empty or missing a header row.']);
        }

        // Holds all parsed rows for the Blade table
        $data = [];

        // Loop through every remaining line in the CSV
        while (($row = fgetcsv($handle)) !== false) {
            // Skip completely blank lines
            if ($row === [null]) {
                continue;
            }

            // Skip rows with missing SampleCount ($row[4]) or too few columns for $row[9]
            if (!isset($row[4], $row[9]) || $row[4] === '') {
                continue;
            }

            // Calculate Good Sample and Bad Sample from SampleCount and Consistency (%)
            $sampleCount = (float) $row[4];
            $consistency = (float) $row[9];
            $goodSample  = ($sampleCount * $consistency) / 100;
            $badSample   = $sampleCount - $goodSample;

            $data[] = [
                'Provider'      => trim((string) $row[0]),
                'AggregateDate' => trim((string) $row[2]),
                'SampleCount'   => $row[4],
                'Technology'    => trim((string) $row[6]),
                'Consistency'   => $consistency,
                'Good Sample'   => $goodSample,
                'Bad Sample'    => $badSample,
            ];
        }

        // Close the file handle once reading is done
        fclose($handle);

        // Define the three technologies we want separate charts for
        $technologies = ['cellular', 'lte', '5g'];

        // Collect all unique dates in order so every provider shares the same X-axis
        $dates = collect($data)->pluck('AggregateDate')->unique()->values();

        // Define the three providers to compare on each chart
        $providers = ['Smart', 'Globe', 'DITO'];

        // Holds the final chart data for all three technologies
        $charts = [];

        foreach ($technologies as $tech) {
            $series = [];

            foreach ($providers as $provider) {
                $points = [];

                foreach ($dates as $date) {
                    // Find matching record for this technology, provider, and date
                    $match = collect($data)->first(function ($row) use ($tech, $provider, $date) {
                        return strtolower($row['Technology']) === $tech
                            && strcasecmp($row['Provider'], $provider) === 0
                            && $row['AggregateDate'] === $date;
                    });

                    // Use null when a provider has no entry for that date
                    $points[] = $match ? (float) $match['Consistency'] : null;
                }

                $series[] = [
                    'label' => $provider,
                    'data'  => $points,
                ];
            }

            $charts[$tech] = [
                'labels'   => $dates,
                'datasets' => $series,
            ];
        }

        // Group all parsed rows by AggregateDate so we can sum daily Good Sample and Bad Sample
        $groupedByDate = collect($data)->groupBy(function ($row) {
            return trim((string) $row['AggregateDate']);
        });

        // Extract unique dates for the X-axis
        $sampleDates = $groupedByDate->keys()->values();

        // Sum Good Sample and Bad Sample for each date
        $dailyGoodSamples = $groupedByDate->map(function ($rowsForDate) {
            return round((float) $rowsForDate->sum('Good Sample'), 2);
        })->values();

        $dailyBadSamples = $groupedByDate->map(function ($rowsForDate) {
            return round((float) $rowsForDate->sum('Bad Sample'), 2);
        })->values();

        // Structure data for a grouped bar chart in Chart.js
        $sampleChart = [
            'labels'   => $sampleDates,
            'datasets' => [
                [
                    'label' => 'Good Sample',
                    'data'  => $dailyGoodSamples,
                ],
                [
                    'label' => 'Bad Sample',
                    'data'  => $dailyBadSamples,
                ],
            ],
        ];

        // Pass $data, $charts, and $sampleChart to the Blade view
        return view('csv-upload', compact('data', 'charts', 'sampleChart'));

        
    }
}   