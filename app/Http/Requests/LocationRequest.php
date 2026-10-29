<?php

namespace App\Http\Requests;

use App\Models\Location;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class LocationRequest extends FormRequest
{
    private const COUNTRY_CODES = 'AD AE AF AG AI AL AM AO AQ AR AS AT AU AW AX AZ BA BB BD BE BF BG BH BI BJ BL BM BN BO BQ BR BS BT BV BW BY BZ CA CC CD CF CG CH CI CK CL CM CN CO CR CU CV CW CX CY CZ DE DJ DK DM DO DZ EC EE EG EH ER ES ET FI FJ FK FM FO FR GA GB GD GE GF GG GH GI GL GM GN GP GQ GR GS GT GU GW GY HK HM HN HR HT HU ID IE IL IM IN IO IQ IR IS IT JE JM JO JP KE KG KH KI KM KN KP KR KW KY KZ LA LB LC LI LK LR LS LT LU LV LY MA MC MD ME MF MG MH MK ML MM MN MO MP MQ MR MS MT MU MV MW MX MY MZ NA NC NE NF NG NI NL NO NP NR NU NZ OM PA PE PF PG PH PK PL PM PN PR PS PT PW PY QA RE RO RS RU RW SA SB SC SD SE SG SH SI SJ SK SL SM SN SO SR SS ST SV SX SY SZ TC TD TF TG TH TJ TK TL TM TN TO TR TT TV TW TZ UA UG UM US UY UZ VA VC VE VG VI VN VU WF WS YE YT ZA ZM ZW';

    public function authorize(): bool
    {
        $location = $this->route('location');

        return $location instanceof Location
            ? Gate::allows('update', $location)
            : Gate::allows('create', Location::class);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('country_code'))) {
            $this->merge(['country_code' => strtoupper(trim($this->input('country_code')))]);
        }
    }

    public function rules(): array
    {
        $location = $this->route('location');
        $updating = $location instanceof Location;
        $required = $updating ? 'sometimes' : 'required';
        $name = $this->input('name', $updating ? $location->name : null);
        $countryCode = $this->input('country_code', $updating ? $location->country_code : null);
        $id = $updating ? $location->getKey() : null;

        return [
            'name' => [$required, 'required', 'string', 'max:255',
                Rule::unique('locations', 'name')->where('country_code', $countryCode)->ignore($id)],
            'city' => [$required, 'required', 'string', 'max:255'],
            'country' => [$required, 'required', 'string', 'max:255'],
            'country_code' => [$required, 'required', 'string', Rule::in(explode(' ', self::COUNTRY_CODES)),
                Rule::unique('locations', 'country_code')->where('name', $name)->ignore($id)],
            'latitude' => [$required, 'required', 'numeric', 'between:-90,90'],
            'longitude' => [$required, 'required', 'numeric', 'between:-180,180'],
            'timezone' => [$required, 'required', 'string', 'timezone'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
