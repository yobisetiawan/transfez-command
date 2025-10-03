<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class TransfezDataCommand extends Command
{

    protected $countries;
    protected $ourCountries;
    protected $selectedCountries;
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:transfez-data';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->selectedCountries();

        foreach ($this->selectedCountries as $country) {
            $banks = $this->bankListOfACountry($country['id']);

            foreach (($banks['data'] ?? []) as $bank) {
                $this->info(' - ' . $bank['name'] . ' (' . $bank['id'] . ')');
                $bankId = DB::table('banks')->insertGetId([
                    'name' => $bank['name'],
                    'code' => $bank['id']
                ]);

                $this->info('Inserted bank with ID: ' . $bankId);

                DB::table('banks_countries')->insert([
                    'country_id' => $this->ourCountries->where('cca3', $country['country_iso_code'])->first()->id,
                    'bank_id' => $bankId
                ]);

                DB::table('banks_options')->insert([
                    'bank_id' => $bankId,
                    'option_key' => 'TRANSFEZ_BANK_CODE',
                    'option_value' => $country['id'],
                ]);

            }
        }


        if(in_array('IDN', config('transfez.available_countries'))) {
            $this->info('Processing Indonesia specific logic...');

            $banks = $this->localPayers();

            foreach (($banks['data'] ?? []) as $bank) {
                $this->info(' - ' . $bank['name'] . ' (' . $bank['id'] . ')');
                $bankId = DB::table('banks')->insertGetId([
                    'name' => $bank['name'],
                    'code' => $bank['id']
                ]);

                $this->info('Inserted bank with ID: ' . $bankId);

                DB::table('banks_countries')->insert([
                    'country_id' => $this->ourCountries->where('cca3', 'IDN')->first()->id,
                    'bank_id' => $bankId
                ]);

                DB::table('banks_options')->insert([
                    'bank_id' => $bankId,
                    'option_key' => 'TRANSFEZ_BANK_CODE',
                    'option_value' => $bank['id'],
                ]);

            }
        }


    }

    private function getHeader(): array
    {
        return [
            'Authorization' => config('transfez.auth_key'),
            'Accept' => 'application/json',
        ];
    }

    private function listOfSupportedCountries()
    {
        $countries = Http::withHeaders($this->getHeader())
            ->get(config('transfez.url') . '/payers/cbse', ['per_page' => 100000])
            ->json();

        $this->countries = collect($countries['data'] ?? []);
    }

    private function bankListOfACountry(int $payer_id): array
    {
        return Http::withHeaders($this->getHeader())
            ->get(config('transfez.url') . '/payers/' . $payer_id . '/banks', ['per_page' => 100000])
            ->json();
    }

    private function localPayers()
    {
       return Http::withHeaders($this->getHeader())
            ->get(config('transfez.url') . '/payers', ['per_page' => 100000])
            ->json();
    }

    private function selectedCountries()
    {
        $this->listOfSupportedCountries();

        $countries = $this->countries;
        $availableCountries = config('transfez.available_countries');
        $excludeCountries = config('transfez.exclude_countries');

        if (!empty($availableCountries)) {
            $countries = $countries->whereIn('country_iso_code', $availableCountries);
        }

        $selected = [];
        foreach ($countries as $country) {
            if ($country['currency'] !== 'USD' && !in_array($country['id'], $excludeCountries)) {
                $selected[] = $country;
            }
        }
        $this->selectedCountries = collect($selected);
        $this->ourCountries = DB::table('countries')->whereIn('cca3', $availableCountries)->get();


    }
}
