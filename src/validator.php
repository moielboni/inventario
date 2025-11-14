<?php
// src/validator.php - validación y sanitización
class Validator {
    private $errors = [];
    private $data = [];

    public function __construct(array $data){
        $this->data = $data;
    }

    public function getErrors(){ return $this->errors; }
    public function hasErrors(){ return !empty($this->errors); }

    // sanitizadores básicos
    public static function clean($value){
        if(is_array($value)) return array_map([self::class,'clean'], $value);
        return trim(strip_tags($value));
    }

    public static function cleanAll(array $data){
        return array_map([self::class,'clean'], $data);
    }

    // validadores comunes
    public function required($field, $message = null){
        $value = $this->data[$field] ?? null;
        if($value === null || $value === '') $this->errors[$field] = $message ?: "Campo $field es requerido";
        return $this;
    }

    public function integer($field, $message = null){
        if(isset($this->data[$field]) && !filter_var($this->data[$field], FILTER_VALIDATE_INT))
            $this->errors[$field] = $message ?: "Campo $field debe ser un número entero";
        return $this;
    }

    public function float($field, $message = null){
        if(isset($this->data[$field]) && !filter_var($this->data[$field], FILTER_VALIDATE_FLOAT))
            $this->errors[$field] = $message ?: "Campo $field debe ser un número decimal";
        return $this;
    }

    public function email($field, $message = null){
        if(isset($this->data[$field]) && !filter_var($this->data[$field], FILTER_VALIDATE_EMAIL))
            $this->errors[$field] = $message ?: "Email inválido";
        return $this;
    }

    public function maxLen($field, $len, $message = null){
        if(isset($this->data[$field]) && mb_strlen($this->data[$field]) > $len)
            $this->errors[$field] = $message ?: "Campo $field no debe exceder $len caracteres";
        return $this;
    }

    public function minLen($field, $len, $message = null){
        if(isset($this->data[$field]) && mb_strlen($this->data[$field]) < $len)
            $this->errors[$field] = $message ?: "Campo $field debe tener al menos $len caracteres";
        return $this;
    }

    public function regex($field, $pattern, $message = null){
        if(isset($this->data[$field]) && !preg_match($pattern, $this->data[$field]))
            $this->errors[$field] = $message ?: "Formato inválido para $field";
        return $this;
    }

    // validar archivos
    public function file($field, $maxSize = 2097152, $types = ['image/jpeg','image/png'], $message = null){
        if(empty($_FILES[$field])) return $this;
        $file = $_FILES[$field];
        if($file['error'] !== UPLOAD_ERR_OK)
            $this->errors[$field] = $message ?: "Error al subir archivo";
        elseif($file['size'] > $maxSize)
            $this->errors[$field] = $message ?: "Archivo demasiado grande";
        else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            if(!in_array($finfo->file($file['tmp_name']), $types))
                $this->errors[$field] = $message ?: "Tipo de archivo no permitido";
        }
        return $this;
    }
}