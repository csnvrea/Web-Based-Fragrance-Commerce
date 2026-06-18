<?php
class Product {
    protected string $name;
    protected string $tagline;
    protected string $description;
    protected float  $price;
    protected int    $stock;
    protected string $image;
    protected bool   $on_sale;

    public function __construct(string $name, string $tagline, string $description, float $price, int $stock, string $image = '', bool $on_sale = false) {
        $this->name        = $name;
        $this->tagline     = $tagline;
        $this->description = $description;
        $this->price       = ($price < 0) ? 0 : $price;
        $this->stock       = ($stock < 0) ? 0 : $stock;
        $this->image       = $image;
        $this->on_sale     = $on_sale;
    }

    public function __set(string $name, mixed $value): void {
        if ($name === 'price' && $value < 0) {
            $this->price = 0;
        } elseif ($name === 'stock' && $value < 0) {
            $this->stock = 0;
        } else {
            $this->$name = $value;
        }
    }

    public function __get(string $name): mixed {
        return $this->$name;
    }

    public function __toString(): string {
        $output  = "<p><strong>" . $this->name . "</strong><br>";
        $output .= "Tagline: " . $this->tagline . "<br>";
        $output .= "Price: $" . number_format($this->price, 2) . "<br>";
        $output .= "Stock: " . $this->stock . "<br>";
        $output .= "On Sale: " . ($this->on_sale ? "Yes" : "No") . "</p>";
        return $output;
    }

    public function buyProduct(int $amount): void {
        if ($this->stock >= $amount) {
            $this->stock -= $amount;
        } else {
            echo "<p>Sorry, only " . $this->stock . " item(s) left in stock.</p>";
        }
    }

    public function isAvailable(): bool {
        return $this->stock > 0;
    }

    public function getFormattedPrice(): string {
        return "₱" . number_format($this->price, 2);
    }

    public function putOnSale(): void {
        $this->on_sale = true;
    }

    public function takeOffSale(): void {
        $this->on_sale = false;
    }
}

class FeaturedProduct extends Product {
    private string $badge_text;

    public function __construct(string $name, string $tagline, string $description, float $price, int $stock, string $image = '', bool $on_sale = false, string $badge_text = 'Featured') {
        parent::__construct($name, $tagline, $description, $price, $stock, $image, $on_sale);
        $this->badge_text = $badge_text;
    }

    public function __toString(): string {
        $output  = "<p><strong>[" . $this->badge_text . "] " . $this->name . "</strong><br>";
        $output .= "Price: " . $this->getFormattedPrice() . "<br>";
        $output .= "Stock: " . $this->stock . "</p>";
        return $output;
    }

    public function getBadge(): string {
        return $this->badge_text;
    }
}