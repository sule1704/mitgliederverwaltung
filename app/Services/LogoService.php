<?php

namespace App\Services;

use App\Models\Prunksitzung;
use App\Models\PrunksitzungLogo;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;

/**
 * Speichert das Logo einer Veranstaltung (PNG oder JPEG), das später auf das gedruckte Ticket kommt.
 */
class LogoService
{
    public const MAX_BYTES = 2 * 1024 * 1024;

    public const MAX_KANTE = 4000;

    /**
     * Erlaubte Bildtypen (IMAGETYPE_*) und ihr MIME-Typ.
     *
     * @var array<int, string>
     */
    private const TYPEN = [
        IMAGETYPE_PNG => 'image/png',
        IMAGETYPE_JPEG => 'image/jpeg',
    ];

    /**
     * Prüft das Bild anhand seiner tatsächlichen Daten (nicht anhand des Dateinamens).
     *
     * @return array{mime: string, breite: int, hoehe: int}
     *
     * @throws InvalidArgumentException wenn das Bild nicht zulässig ist
     */
    public function pruefen(string $inhalt): array
    {
        if (strlen($inhalt) > self::MAX_BYTES) {
            throw new InvalidArgumentException('Das Logo darf höchstens 2 MB groß sein.');
        }

        $info = @getimagesizefromstring($inhalt);
        if ($info === false || ! isset(self::TYPEN[$info[2]])) {
            throw new InvalidArgumentException('Das Logo muss ein gültiges PNG- oder JPG-Bild sein.');
        }

        [$breite, $hoehe] = $info;
        if ($breite < 1 || $hoehe < 1 || $breite > self::MAX_KANTE || $hoehe > self::MAX_KANTE) {
            throw new InvalidArgumentException('Das Logo darf höchstens '.self::MAX_KANTE.' × '.self::MAX_KANTE.' Pixel groß sein.');
        }

        return ['mime' => self::TYPEN[$info[2]], 'breite' => $breite, 'hoehe' => $hoehe];
    }

    /**
     * Speichert das Bild und ersetzt ein vorhandenes Logo.
     *
     * @throws InvalidArgumentException wenn das Bild nicht zulässig ist
     */
    public function speichern(Prunksitzung $prunksitzung, UploadedFile $datei): PrunksitzungLogo
    {
        $inhalt = (string) file_get_contents($datei->getRealPath());
        $bild = $this->pruefen($inhalt);

        return PrunksitzungLogo::updateOrCreate(
            ['prunksitzung_id' => $prunksitzung->id],
            $bild + [
                'dateiname' => mb_substr(basename($datei->getClientOriginalName()), 0, 255),
                'groesse' => strlen($inhalt),
                'daten' => base64_encode($inhalt),
            ],
        );
    }

    public function entfernen(Prunksitzung $prunksitzung): void
    {
        PrunksitzungLogo::where('prunksitzung_id', $prunksitzung->id)->delete();
    }
}
