USE moja_strona_lab9;

UPDATE page_list 
SET page_content = '<section class="filmy">
  <h2>Materiały wideo</h2>

  <article class="video">
    <h3>Dlaczego słuchawki przewodowe</h3>
    <p>Kilka powodów dlaczego słuchawki przewodowe nie tylko mają sens, ale mogą być nawet lepszym rozwiązaniem.</p>
    <figure>
      <iframe
        src="https://www.youtube-nocookie.com/embed/vGH5220CHuY"
        title="Sluchawki przewodowe"
        allow="accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
        allowfullscreen
        loading="lazy"
      ></iframe>
      <figcaption>
        <a href="https://youtu.be/vGH5220CHuY" target="_blank" rel="noopener">Obejrzyj na YT</a>
      </figcaption>
    </figure>
    </article>

  <article class="video">
    <h3>Jak stworzyć własną audiotekę</h3>
    <p>Kilka wskazówek jak stworzyć własną niezależną bibliotekę audio.</p>
    <figure>
      <iframe
        src="https://www.youtube-nocookie.com/embed/QAyk2vsT3y0"
        title="Wlasna kolekcja"
        allow="accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
        allowfullscreen
        loading="lazy"
      ></iframe>
      <figcaption>
        <a href="https://youtu.be/QAyk2vsT3y0" target="_blank" rel="noopener">Obejrzyj na YT</a>
      </figcaption>
    </figure>
  </article>

  <article class="video">
    <h3>Głębia bitowa vs. Częstotliwość próbkowania</h3>
    <p>Co oznacza 16bit/44.1kHz i która z tych wartości ma większe znaczenie.</p>
    <figure>
      <iframe
        src="https://www.youtube-nocookie.com/embed/UBKJCx6UJoM"
        title="Co robi roznice"
        allow="accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
        allowfullscreen
        loading="lazy"
      ></iframe>
      <figcaption>
        <a href="https://youtu.be/UBKJCx6UJoM" target="_blank" rel="noopener">Obejrzyj na YT</a>
      </figcaption>
    </figure>
  </article>
</section>'
WHERE alias = 'filmy';
