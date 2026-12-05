<?php

declare(strict_types=1);

// guitar model
final class Guitar extends Model
{
    // allowed guitar conditions
    public const CONDITIONS = ['Excellent', 'Good', 'Fair', 'Needs Maintenance'];

    // list guitars with type name
    public function all(): array
    {
        return $this->run(
            'SELECT guitars.*, guitar_types.name AS type_name
             FROM guitars JOIN guitar_types ON guitar_types.id = guitars.type_id
             ORDER BY guitars.id'
        )->fetchAll();
    }

    // find guitar by id
    public function find(int $id): array
    {
        return $this->one('SELECT * FROM guitars WHERE id = ?', [$id]);
    }

    // save guitar data and image
    public function save(array $data, ?int $id, array $upload = []): void
    {
        // validate guitar condition
        $condition = $data['condition_status'] ?? '';
        if (!in_array($condition, self::CONDITIONS, true)) {
            throw new DomainException('Choose a valid guitar condition.');
        }
        // build guitar fields
        $fields = [
            $this->required($data['name'] ?? '', 'Model name', 150),
            $this->required($data['brand'] ?? '', 'Brand', 100),
            $this->integer($data['type_id'] ?? '', 'Guitar type', 1),
            $condition,
            $this->money($data['daily_rate'] ?? '', 'Daily rate'),
        ];
        // prepare stock and image
        $stock = $this->integer($data['stock'] ?? '', 'Stock', 0);
        $image = $this->uploadImage($upload);
        $previousImage = null;

        try {
            // insert or update guitar
            if ($id === null) {
                $this->run(
                    'INSERT INTO guitars (name, brand, type_id, condition_status, daily_rate, stock, available_stock, image_path)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                    [...$fields, $stock, $stock, $image]
                );
            } else {
                $this->transaction(function () use ($id, $fields, $stock, $image, &$previousImage): void {
                    $guitar = $this->one('SELECT * FROM guitars WHERE id = ? FOR UPDATE', [$id]);
                    $rented = (int) $guitar['stock'] - (int) $guitar['available_stock'];
                    if ($stock < $rented) {
                        throw new DomainException("Stock cannot be lower than the $rented currently rented unit(s).");
                    }
                    $previousImage = $guitar['image_path'];
                    $this->change(
                        'UPDATE guitars SET name = ?, brand = ?, type_id = ?, condition_status = ?, daily_rate = ?,
                         stock = ?, available_stock = ?, image_path = ? WHERE id = ?',
                        [...$fields, $stock, $stock - $rented, $image ?? $previousImage, $id]
                    );
                });
            }
        } catch (Throwable $error) {
            // remove new image on failure
            $this->removeUpload($image);
            throw $error;
        }

        // remove replaced image
        if ($image !== null) {
            $this->removeUpload($previousImage);
        }
    }

    // delete guitar and its image
    public function delete(int $id): void
    {
        $image = null;
        $this->transaction(function () use ($id, &$image): void {
            $guitar = $this->one('SELECT image_path FROM guitars WHERE id = ? FOR UPDATE', [$id]);
            $this->change('DELETE FROM guitars WHERE id = ?', [$id]);
            $image = $guitar['image_path'];
        });
        // remove stored image file
        $this->removeUpload($image);
    }

    // save uploaded image file
    private function uploadImage(array $upload): ?string
    {
        // skip when no file selected
        $error = $upload['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        // validate upload size
        if ($error !== UPLOAD_ERR_OK || $upload['size'] > 5 * 1024 * 1024) {
            throw new DomainException('Upload failed. Select an image no larger than 5 MB.');
        }

        // detect image extension
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        $extension = $extensions[(new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name'])] ?? null;
        if ($extension === null) {
            throw new DomainException('Select a JPG, PNG, WEBP, or GIF image.');
        }

        // create upload directory
        $directory = __DIR__ . '/../assets/uploads';
        if (!is_dir($directory) && !@mkdir($directory, 0755) && !is_dir($directory)) {
            throw new DomainException('The image upload directory could not be created.');
        }
        // move uploaded file to storage
        $filename = bin2hex(random_bytes(16)) . '.' . $extension;
        if (!@move_uploaded_file($upload['tmp_name'], "$directory/$filename")) {
            throw new DomainException('The image could not be saved.');
        }
        return "assets/uploads/$filename";
    }

    // delete managed upload file
    private function removeUpload(?string $path): void
    {
        if ($path !== null && preg_match('~^assets/uploads/[a-f0-9]{32}\.(jpg|png|webp|gif)$~D', $path)) {
            @unlink(__DIR__ . '/../' . $path);
        }
    }
}
