<?php

namespace App\Support\Mappers;

use App\Models\Company;
use App\Models\User;
use App\Models\MicroSip\Company as MicroSipCompany;
use App\Models\MicroSip\SalesDocument;

class SalesDocumentToBillMapper
{
    /**
     * Map a Microsip SalesDocument into attributes for a Bill.
     *
     * @param SalesDocument $doc
     * @return array<string, mixed>
     */
    public static function map(SalesDocument $doc): array
    {
        return [
            'client_id'      => self::mapClientId($doc),
            'company_id'     => self::mapCompanyId($doc),
            'seller_id'      => self::mapSellerId($doc),
            'type'           => self::mapTypeByPaymentCondition($doc->paymentCondition?->NOMBRE),
            'status_id'      => null,
            'total'          => $doc->amount,
            'cfdi_usage'     => $doc->cfdi_usage,
            'payment_type'   => self::mapPaymentType($doc->paymentCondition?->NOMBRE),
            'payment_method' => self::mapPaymentMethod($doc->payment_method),
            'is_draft'       => false,
        ];
    }

    /**
     * Resolve company_id by matching RFC from Microsip with your local companies.
     */
    protected static function mapCompanyId(SalesDocument $doc): ?string
    {
        return Company::where('rfc', MicroSipCompany::first()->RFC)->value('id');
    }

    /**
     * Resolve client_id by matching the RFC from Microsip client address.
     */
    protected static function mapClientId(SalesDocument $doc): ?string
    {
        $clientRfc = $doc->client?->address?->rfc;
        if (! $clientRfc) {
            return null;
        }

        $company = Company::where('rfc', $doc->client?->address?->rfc)->with('client')->first();

        return $company?->client?->id;
    }

    /**
     * Resolve seller_id by matching internal_id with Microsip seller name.
     *
     * @param SalesDocument $doc
     * @return string|null
     */
    protected static function mapSellerId(SalesDocument $doc): ?string
    {
        $sellerName = $doc->seller?->NOMBRE;
        if (! $sellerName) {
            return null;
        }

        return User::where('internal_id', $sellerName)->value('id');
    }

    /**
     * Map Microsip payment condition name to Bill payment type.
     *
     * @param string|null $condName
     * @return string|null
     */
    protected static function mapPaymentType(?string $condName): ?string
    {
        if (! $condName) {
            return null;
        }

        $normalized = strtoupper(trim($condName));

        return match ($normalized) {
            'CONTADO' => 'pue',
            'CRÉDITO', 'CREDITO' => 'ppd',
            default => null,
        };
    }

    /**
     * Map Microsip payment method to SAT payment method code.
     *
     * @link https://www.sat.gob.mx/consultas/45323/catalogo-de-formas-de-pago
     *
     * @param string|null $formaPago
     * @return string|null
     */
    protected static function mapPaymentMethod(?string $formaPago): ?string
    {
        if (! $formaPago) {
            return null;
        }

        $normalized = strtoupper(trim($formaPago));

        return match ($normalized) {
            'EFECTIVO'        => '01',
            'CHEQUE'          => '02',
            'TRANSFERENCIA'   => '03',
            'TARJETA'         => '04',
            default           => null,
        };
    }

    /**
     * Map payment condition name to Bill type.
     *
     * @param string|null $condName
     * @return string
     */
    protected static function mapTypeByPaymentCondition(?string $condName): string
    {
        if (! $condName) {
            return 'provisional';
        }

        $normalized = strtoupper(trim($condName));

        return match ($normalized) {
            'CONTADO' => 'full',
            'CRÉDITO', 'CREDITO' => 'credit',
            'COTIZACIÓN', 'COTIZACION' => 'quotation',
            default => 'provisional',
        };
    }
}
