<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Http\UploadedFile;
use LogicException;

/**
 * The body of POST /admin/customers/import/read: one file, of at most MAX_KILOBYTES. What it is
 * is told from its bytes by SheetReader, which refuses what it cannot read with a sentence of its
 * own, so no type is asked here: Excel's own CSV is sent under several.
 */
final class CustomerFileRequest extends AdminWriteRequest
{
    public const string FIELD = 'file';

    public const string MISSING = 'admin/customers.import.refusals.missing';

    public const string SIZE = 'admin/customers.import.refusals.size';

    /** The kilobytes the upload is refused above, the sentence's 5 MB. */
    public const int MAX_KILOBYTES = 5120;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [self::FIELD => ['required', 'file', 'max:'.self::MAX_KILOBYTES]];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            self::FIELD.'.required' => StaffRequest::line(self::MISSING),
            self::FIELD.'.file' => StaffRequest::line(self::MISSING),
            self::FIELD.'.uploaded' => StaffRequest::line(self::SIZE),
            self::FIELD.'.max' => StaffRequest::line(self::SIZE),
        ];
    }

    public function sheet(): UploadedFile
    {
        $file = $this->file(self::FIELD);

        return $file instanceof UploadedFile ? $file : throw new LogicException('The file was validated as one and is not.');
    }
}
