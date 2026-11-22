<?php

namespace App\Http\Controllers\Web;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\ShipmentEtaService;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class ShipmentReportController extends Controller
{
    public function __invoke(Request $request, int $shipment, ShipmentEtaService $eta): Response
    {
        $query = Shipment::query();
        if ($request->user()->role === UserRole::CUSTOMER) {
            $query->where('customer_id', $request->user()->id);
        }
        $record = $query->with(['carrier', 'origin', 'destination', 'items',
            'trackingEvents' => fn ($q) => $q->with('location')->orderBy('occurred_at')->orderBy('id'), 'exceptions'])->findOrFail($shipment);
        Gate::authorize('view', $record);
        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('isJavascriptEnabled', false);
        $options->set('chroot', public_path());
        $options->set('defaultFont', 'DejaVu Sans');
        $fontCache = storage_path('framework/cache/dompdf');
        if (! is_dir($fontCache)) {
            mkdir($fontCache, 0755, true);
        }
        $options->set('fontCache', $fontCache);
        $options->set('tempDir', $fontCache);
        $pdf = new Dompdf($options);
        $printLogo = str_replace('fill="url(#cargo)"', 'fill="#0c313a"', file_get_contents(public_path('images/cargotrace-logo.svg')));
        $logo = 'data:image/svg+xml;base64,'.base64_encode($printLogo);
        $pdf->loadHtml(view('reports.shipment', ['shipment' => $record, 'delay' => $eta->assess($record), 'logo' => $logo])->render());
        $pdf->setPaper('A4');
        $pdf->render();
        $filename = 'CargoTrace-'.preg_replace('/[^A-Za-z0-9_-]/', '-', $record->shipment_number).'.pdf';
        return response($pdf->output(), 200, ['Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
