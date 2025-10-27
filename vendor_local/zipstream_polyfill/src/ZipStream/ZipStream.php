<?php
namespace ZipStream;

use ZipStream\Option\Archive as ArchiveOptions;

/**
 * Полифилл ZipStream для PhpSpreadsheet 5.x (внутри ZipArchive + temp-файл)
 */
class ZipStream
{
    /** @var \ZipArchive */
    private $zip;
    /** @var string */
    private $tmp;
    /** @var resource|null */
    private $out;
    /** @var bool */
    private $finished = false;

    public function __construct($name = null, ArchiveOptions $options = null)
    {
        $this->out = $options ? $options->getOutputStream() : null;

        $this->tmp = tempnam(sys_get_temp_dir(), 'zsp_');
        $this->zip = new \ZipArchive();
        $ok = $this->zip->open($this->tmp, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        if ($ok !== true) {
            throw new \RuntimeException('Не удалось создать временный ZIP: ' . $this->tmp);
        }
    }

    public function addFileFromStream($path, $stream, $options = [])
    {
        $data = stream_get_contents($stream);
        if ($data === false) $data = '';
        $this->zip->addFromString($path, $data);
    }

    public function addFile($path, $data, $options = [])
    {
        $this->zip->addFromString($path, (string)$data);
    }

    public function finish()
    {
        if ($this->finished) return;
        $this->finished = true;

        $this->zip->close();

        $fp = fopen($this->tmp, 'rb');
        if ($fp) {
            if (is_resource($this->out)) {
                stream_copy_to_stream($fp, $this->out);
            } else {
                fpassthru($fp);
            }
            fclose($fp);
        }
        @unlink($this->tmp);
    }

    public function output()
    {
        $this->finish();
    }

    public function __destruct()
    {
        if (!$this->finished) {
            $this->finish();
        }
    }
}