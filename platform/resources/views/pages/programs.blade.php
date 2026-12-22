<x-layout :title="__('Academic Programs')" :description="__('Law courses for each academic year of the English Section.')">
  <x-banner photo="library" :title="__('Academic Programs')" :text="__('Each academic year has its own subjects.')"/>
  <section class="band">
    <div class="wrap">
      <x-year-cards :years="$years" level="h2"/>
    </div>
  </section>
  <x-closing :title="__('Not sure which course you need?')" :text="__('Tell us your year and what you find difficult.')" :button="__('Contact Us')" :href="route('contact')"/>
</x-layout>
