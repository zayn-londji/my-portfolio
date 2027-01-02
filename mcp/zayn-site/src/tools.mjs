import { z } from 'zod';

function okResult(data) {
  return {
    content: [
      {
        type: 'text',
        text: JSON.stringify(data, null, 2),
      },
    ],
  };
}

function errorResult(error) {
  const message = error instanceof Error ? error.message : String(error);
  return {
    isError: true,
    content: [
      {
        type: 'text',
        text: message,
      },
    ],
  };
}

function wrap(handler) {
  return async (args) => {
    try {
      const result = await handler(args ?? {});
      return okResult(result);
    } catch (error) {
      return errorResult(error);
    }
  };
}

const faqItemSchema = z.object({
  question: z.string().min(1),
  answer: z.string().min(1),
});

const keyStepSchema = z.object({
  title: z.string().min(1),
  detail: z.string().min(1),
});

const metricSchema = z.object({
  value: z.string().min(1),
  suffix: z.string().optional(),
  label: z.string().min(1),
});

const galleryItemSchema = z.object({
  image: z.string().min(1),
  caption: z.string().optional(),
  alt: z.string().optional(),
});

const resourceSchema = z.object({
  label: z.string().min(1),
  type: z.string().optional(),
  url: z.string().url().optional(),
  file_path: z.string().optional(),
});

const lessonInputSchema = z.object({
  module_title: z.string().min(1),
  title: z.string().min(1),
  slug: z.string().optional(),
  video_url: z.string().url().optional(),
  content_markdown: z.string().optional(),
  resources: z.array(resourceSchema).optional(),
  duration_minutes: z.number().int().min(0).max(1440).optional(),
  is_free_preview: z.boolean().optional(),
  sort_order: z.number().int().min(0).optional(),
});

const courseLevels = z.enum([
  'Débutant',
  'Intermédiaire',
  'Avancé',
  'Tous niveaux',
  'Créatif & Stratégique',
]);

export function registerTools(server, client) {
  // =========================================================================
  // MEDIA
  // =========================================================================
  server.tool(
    'list_media',
    'Liste les médias de la Médiathèque Filament (uploads storage/app/public et assets public/images|videos).',
    {
      type: z.enum(['all', 'image', 'svg', 'video', 'audio', 'pdf']).optional(),
      source: z.enum(['all', 'storage', 'public_assets']).optional(),
      folder: z.string().optional(),
      search: z.string().optional(),
      sort: z.enum(['newest', 'name_asc', 'size_desc', 'size_asc']).optional(),
      per_page: z.number().int().min(1).max(100).optional(),
      page: z.number().int().min(1).optional(),
    },
    wrap((query) => client.request('GET', '/api/v1/media', { query })),
  );

  server.tool(
    'upload_media',
    'Upload un fichier local (image, SVG, vidéo, audio, PDF) vers la Médiathèque avec conversion WebP optionnelle (activée par défaut). Retourne `storage_path` (à utiliser pour Post.cover_image / og_image) et `relative_url` (à utiliser pour CaseStudy.cover_image / gallery / Course.cover_image).',
    {
      file_path: z.string().min(1).describe('Chemin local absolu du fichier à envoyer.'),
      directory: z.string().optional().describe('Dossier cible dans storage/app/public (ex. blog/covers, case-studies/mockups, courses/covers).'),
      optimize_webp: z.boolean().optional().describe('Convertit PNG/JPG/JPEG en WebP (true par défaut).'),
    },
    wrap(({ file_path, directory, optimize_webp }) =>
      client.uploadMedia(file_path, {
        directory,
        optimizeWebp: optimize_webp ?? true,
      }),
    ),
  );

  server.tool(
    'delete_media',
    'Supprime un média uploadé (source=storage) via son ID encodé. Les assets statiques du site sont protégés.',
    {
      media_id: z.string().min(1),
    },
    wrap(({ media_id }) => client.request('DELETE', `/api/v1/media/${encodeURIComponent(media_id)}`)),
  );

  // =========================================================================
  // POSTS (BLOG)
  // =========================================================================
  server.tool(
    'list_posts',
    'Liste les articles de blog. Par défaut renvoie les publiés ; passer status="draft" ou "all" pour inclure les brouillons.',
    {
      status: z.enum(['published', 'draft', 'all']).optional(),
      category: z.string().optional(),
      is_premium: z.boolean().optional(),
      search: z.string().optional(),
      per_page: z.number().int().min(1).max(100).optional(),
      page: z.number().int().min(1).optional(),
    },
    wrap((query) => client.request('GET', '/api/v1/posts', { query })),
  );

  server.tool(
    'get_post',
    'Récupère un article par son slug avec url, admin_url et seo_summary. Passer include_drafts=true pour lire un brouillon.',
    {
      slug: z.string().min(1),
      include_drafts: z.boolean().optional(),
    },
    wrap(({ slug, include_drafts }) =>
      client.request('GET', `/api/v1/posts/${encodeURIComponent(slug)}`, {
        query: include_drafts ? { include_drafts: 1 } : undefined,
      }),
    ),
  );

  server.tool(
    'create_post',
    'Crée un article de blog (BROUILLON par défaut, status="draft"). Pour Post.cover_image et og_image, utiliser `storage_path` retourné par upload_media (ou un chemin /images/...). Ne passer status="published" que sur demande explicite de Zayn.',
    {
      title: z.string().min(1),
      content_markdown: z.string().min(1),
      subtitle: z.string().optional(),
      slug: z.string().optional(),
      excerpt: z.string().optional(),
      category: z.string().optional(),
      tags: z.array(z.string()).optional(),
      cover_image: z.string().optional().describe('storage_path (upload_media) ou chemin /images/...'),
      cover_image_alt: z.string().optional(),
      cover_image_caption: z.string().optional(),
      video_embed_url: z.string().url().optional(),
      reading_time_minutes: z.number().int().min(1).max(120).optional(),
      show_toc: z.boolean().optional(),
      key_takeaways: z.array(z.string()).optional(),
      faq_items: z.array(faqItemSchema).optional(),
      related_course_id: z.number().int().positive().optional(),
      cta_title: z.string().optional(),
      cta_description: z.string().optional(),
      cta_button_label: z.string().optional(),
      cta_button_url: z.string().url().optional(),
      is_premium: z.boolean().optional(),
      is_featured: z.boolean().optional(),
      preview_paragraphs: z.number().int().min(1).max(8).optional(),
      paywall_title: z.string().optional(),
      paywall_benefits: z.array(z.string()).optional(),
      price_cents: z.number().int().min(0).optional(),
      price_xaf: z.number().int().min(0).optional(),
      currency: z.string().optional(),
      focus_keyword: z.string().optional(),
      seo_keywords: z.array(z.string()).optional(),
      meta_title: z.string().optional(),
      meta_description: z.string().optional(),
      canonical_url: z.string().url().optional(),
      og_image: z.string().optional().describe('storage_path (upload_media) ou chemin /images/...'),
      robots_noindex: z.boolean().optional(),
      schema_type: z.enum(['BlogPosting', 'Article', 'HowTo', 'NewsArticle']).optional(),
      status: z.enum(['draft', 'published']).optional(),
      published_via: z.string().optional(),
      published_at: z.string().optional(),
    },
    wrap((args) =>
      client.request('POST', '/api/v1/posts', {
        body: {
          ...args,
          published_via: args.published_via ?? 'mcp',
        },
      }),
    ),
  );

  server.tool(
    'update_post',
    'Met à jour partiellement un article existant identifié par son slug.',
    {
      slug: z.string().min(1),
      new_slug: z.string().optional(),
      title: z.string().optional(),
      subtitle: z.string().nullable().optional(),
      excerpt: z.string().nullable().optional(),
      content_markdown: z.string().optional(),
      category: z.string().optional(),
      tags: z.array(z.string()).optional(),
      cover_image: z.string().nullable().optional(),
      cover_image_alt: z.string().nullable().optional(),
      cover_image_caption: z.string().nullable().optional(),
      video_embed_url: z.string().url().nullable().optional(),
      reading_time_minutes: z.number().int().min(1).max(120).optional(),
      show_toc: z.boolean().optional(),
      key_takeaways: z.array(z.string()).optional(),
      faq_items: z.array(faqItemSchema).optional(),
      related_course_id: z.number().int().positive().nullable().optional(),
      cta_title: z.string().nullable().optional(),
      cta_description: z.string().nullable().optional(),
      cta_button_label: z.string().nullable().optional(),
      cta_button_url: z.string().url().nullable().optional(),
      is_premium: z.boolean().optional(),
      is_featured: z.boolean().optional(),
      preview_paragraphs: z.number().int().min(1).max(8).optional(),
      paywall_title: z.string().nullable().optional(),
      paywall_benefits: z.array(z.string()).optional(),
      price_cents: z.number().int().min(0).optional(),
      price_xaf: z.number().int().min(0).optional(),
      focus_keyword: z.string().nullable().optional(),
      seo_keywords: z.array(z.string()).optional(),
      meta_title: z.string().nullable().optional(),
      meta_description: z.string().nullable().optional(),
      canonical_url: z.string().url().nullable().optional(),
      og_image: z.string().nullable().optional(),
      robots_noindex: z.boolean().optional(),
      schema_type: z.enum(['BlogPosting', 'Article', 'HowTo', 'NewsArticle']).optional(),
      status: z.enum(['draft', 'published']).optional(),
      published_at: z.string().nullable().optional(),
    },
    wrap(({ slug, new_slug, ...fields }) => {
      const body = { ...fields };
      if (new_slug !== undefined) {
        body.slug = new_slug;
      }
      return client.request('PATCH', `/api/v1/posts/${encodeURIComponent(slug)}`, { body });
    }),
  );

  server.tool(
    'delete_post',
    'Supprime (soft-delete) un article de blog par son slug.',
    {
      slug: z.string().min(1),
    },
    wrap(({ slug }) => client.request('DELETE', `/api/v1/posts/${encodeURIComponent(slug)}`)),
  );

  // =========================================================================
  // CASE STUDIES (RÉALISATIONS)
  // =========================================================================
  server.tool(
    'list_case_studies',
    'Liste les études de cas / réalisations (filtre par status, category, search).',
    {
      status: z.enum(['all', 'published', 'draft']).optional(),
      category: z.string().optional(),
      search: z.string().optional(),
      per_page: z.number().int().min(1).max(100).optional(),
      page: z.number().int().min(1).optional(),
    },
    wrap((query) => client.request('GET', '/api/v1/case-studies', { query })),
  );

  server.tool(
    'get_case_study',
    'Récupère une étude de cas par son slug avec url, admin_url et seo_summary.',
    {
      slug: z.string().min(1),
    },
    wrap(({ slug }) => client.request('GET', `/api/v1/case-studies/${encodeURIComponent(slug)}`)),
  );

  server.tool(
    'create_case_study',
    'Crée une réalisation / étude de cas (BROUILLON par défaut, publish=false, published_at=null). Pour cover_image et gallery[].image, utiliser `relative_url` retourné par upload_media (ex. /storage/...) ou /images/....',
    {
      title: z.string().min(1),
      client_name: z.string().min(1),
      industry: z.string().min(1),
      category: z.string().min(1),
      summary: z.string().min(1),
      slug: z.string().optional(),
      timeline: z.string().optional(),
      role: z.string().optional(),
      location: z.string().optional(),
      challenge: z.string().optional(),
      solution: z.string().optional(),
      results: z.string().optional(),
      key_steps: z.array(keyStepSchema).optional(),
      deliverables: z.array(z.string()).optional(),
      tools: z.array(z.string()).optional(),
      metrics: z.array(metricSchema).optional(),
      cover_image: z.string().optional().describe('relative_url (upload_media) ou chemin /images/...'),
      gallery: z.array(galleryItemSchema).optional(),
      video_url: z.string().url().optional(),
      website_url: z.string().url().optional(),
      quote_text: z.string().optional(),
      quote_author: z.string().optional(),
      quote_role: z.string().optional(),
      quote_avatar: z.string().optional(),
      is_featured: z.boolean().optional(),
      is_hero_featured: z.boolean().optional(),
      show_on_home: z.boolean().optional(),
      hero_badge: z.string().optional(),
      sort_order: z.number().int().min(0).optional(),
      meta_title: z.string().optional(),
      meta_description: z.string().optional(),
      focus_keyword: z.string().optional(),
      canonical_url: z.string().url().optional(),
      og_image: z.string().optional(),
      robots_noindex: z.boolean().optional(),
      publish: z.boolean().optional(),
      published_at: z.string().optional(),
    },
    wrap((body) => client.request('POST', '/api/v1/case-studies', { body })),
  );

  server.tool(
    'update_case_study',
    'Met à jour partiellement une étude de cas par son slug (publish=true publie, publish=false dépublie).',
    {
      slug: z.string().min(1),
      new_slug: z.string().optional(),
      title: z.string().optional(),
      client_name: z.string().optional(),
      industry: z.string().optional(),
      category: z.string().optional(),
      summary: z.string().optional(),
      timeline: z.string().nullable().optional(),
      role: z.string().nullable().optional(),
      location: z.string().nullable().optional(),
      challenge: z.string().nullable().optional(),
      solution: z.string().nullable().optional(),
      results: z.string().nullable().optional(),
      key_steps: z.array(keyStepSchema).optional(),
      deliverables: z.array(z.string()).optional(),
      tools: z.array(z.string()).optional(),
      metrics: z.array(metricSchema).optional(),
      cover_image: z.string().nullable().optional(),
      gallery: z.array(galleryItemSchema).optional(),
      video_url: z.string().url().nullable().optional(),
      website_url: z.string().url().nullable().optional(),
      quote_text: z.string().nullable().optional(),
      quote_author: z.string().nullable().optional(),
      quote_role: z.string().nullable().optional(),
      quote_avatar: z.string().nullable().optional(),
      is_featured: z.boolean().optional(),
      is_hero_featured: z.boolean().optional(),
      show_on_home: z.boolean().optional(),
      hero_badge: z.string().nullable().optional(),
      sort_order: z.number().int().min(0).optional(),
      meta_title: z.string().nullable().optional(),
      meta_description: z.string().nullable().optional(),
      focus_keyword: z.string().nullable().optional(),
      canonical_url: z.string().url().nullable().optional(),
      og_image: z.string().nullable().optional(),
      robots_noindex: z.boolean().optional(),
      publish: z.boolean().optional(),
      published_at: z.string().nullable().optional(),
    },
    wrap(({ slug, new_slug, ...fields }) => {
      const body = { ...fields };
      if (new_slug !== undefined) {
        body.slug = new_slug;
      }
      return client.request('PATCH', `/api/v1/case-studies/${encodeURIComponent(slug)}`, { body });
    }),
  );

  server.tool(
    'delete_case_study',
    'Supprime (soft-delete) une étude de cas par son slug.',
    {
      slug: z.string().min(1),
    },
    wrap(({ slug }) => client.request('DELETE', `/api/v1/case-studies/${encodeURIComponent(slug)}`)),
  );

  // =========================================================================
  // COURSES & LESSONS (FORMATIONS)
  // =========================================================================
  server.tool(
    'list_courses',
    'Liste les formations avec le nombre de leçons (filtre par status, level, search).',
    {
      status: z.enum(['all', 'published', 'draft']).optional(),
      level: courseLevels.optional(),
      search: z.string().optional(),
      per_page: z.number().int().min(1).max(100).optional(),
      page: z.number().int().min(1).optional(),
    },
    wrap((query) => client.request('GET', '/api/v1/courses', { query })),
  );

  server.tool(
    'get_course',
    'Récupère une formation par son slug avec toutes ses leçons ordonnées, url, admin_url et seo_summary.',
    {
      slug: z.string().min(1),
    },
    wrap(({ slug }) => client.request('GET', `/api/v1/courses/${encodeURIComponent(slug)}`)),
  );

  server.tool(
    'create_course',
    'Crée une formation (BROUILLON par défaut, is_published=false) avec possibilité de créer les leçons en une fois via `lessons`. Pour cover_image, utiliser `relative_url` retourné par upload_media (ex. /storage/...) ou /images/....',
    {
      title: z.string().min(1),
      description: z.string().min(1),
      slug: z.string().optional(),
      subtitle: z.string().optional(),
      course_notes_markdown: z.string().optional(),
      level: courseLevels.optional(),
      duration_label: z.string().optional(),
      price_cents: z.number().int().min(0).optional(),
      price_xaf: z.number().int().min(0).optional(),
      currency: z.string().optional(),
      cover_image: z.string().optional().describe('relative_url (upload_media) ou chemin /images/...'),
      promo_video_url: z.string().url().optional(),
      highlights: z.array(z.string()).optional(),
      resources: z.array(resourceSchema).optional(),
      modules: z.array(z.any()).optional(),
      is_published: z.boolean().optional(),
      is_featured: z.boolean().optional(),
      meta_title: z.string().optional(),
      meta_description: z.string().optional(),
      focus_keyword: z.string().optional(),
      canonical_url: z.string().url().optional(),
      og_image: z.string().optional(),
      robots_noindex: z.boolean().optional(),
      lessons: z.array(lessonInputSchema).optional(),
    },
    wrap((body) => client.request('POST', '/api/v1/courses', { body })),
  );

  server.tool(
    'update_course',
    'Met à jour partiellement une formation existante par son slug.',
    {
      slug: z.string().min(1),
      new_slug: z.string().optional(),
      title: z.string().optional(),
      subtitle: z.string().nullable().optional(),
      description: z.string().optional(),
      course_notes_markdown: z.string().nullable().optional(),
      level: courseLevels.optional(),
      duration_label: z.string().nullable().optional(),
      price_cents: z.number().int().min(0).optional(),
      price_xaf: z.number().int().min(0).optional(),
      currency: z.string().optional(),
      cover_image: z.string().nullable().optional(),
      promo_video_url: z.string().url().nullable().optional(),
      highlights: z.array(z.string()).optional(),
      resources: z.array(resourceSchema).optional(),
      modules: z.array(z.any()).optional(),
      is_published: z.boolean().optional(),
      is_featured: z.boolean().optional(),
      meta_title: z.string().nullable().optional(),
      meta_description: z.string().nullable().optional(),
      focus_keyword: z.string().nullable().optional(),
      canonical_url: z.string().url().nullable().optional(),
      og_image: z.string().nullable().optional(),
      robots_noindex: z.boolean().optional(),
    },
    wrap(({ slug, new_slug, ...fields }) => {
      const body = { ...fields };
      if (new_slug !== undefined) {
        body.slug = new_slug;
      }
      return client.request('PATCH', `/api/v1/courses/${encodeURIComponent(slug)}`, { body });
    }),
  );

  server.tool(
    'delete_course',
    'Supprime (soft-delete) une formation par son slug.',
    {
      slug: z.string().min(1),
    },
    wrap(({ slug }) => client.request('DELETE', `/api/v1/courses/${encodeURIComponent(slug)}`)),
  );

  server.tool(
    'list_course_lessons',
    'Liste les leçons ordonnées d’une formation.',
    {
      course_slug: z.string().min(1),
    },
    wrap(({ course_slug }) =>
      client.request('GET', `/api/v1/courses/${encodeURIComponent(course_slug)}/lessons`),
    ),
  );

  server.tool(
    'create_course_lesson',
    'Ajoute une leçon à une formation existante (sort_order auto-incrémenté si omis).',
    {
      course_slug: z.string().min(1),
      ...lessonInputSchema.shape,
    },
    wrap(({ course_slug, ...body }) =>
      client.request('POST', `/api/v1/courses/${encodeURIComponent(course_slug)}/lessons`, { body }),
    ),
  );

  server.tool(
    'update_course_lesson',
    'Met à jour une leçon d’une formation.',
    {
      course_slug: z.string().min(1),
      lesson_id: z.number().int().positive(),
      module_title: z.string().optional(),
      title: z.string().optional(),
      slug: z.string().optional(),
      video_url: z.string().url().nullable().optional(),
      content_markdown: z.string().nullable().optional(),
      resources: z.array(resourceSchema).optional(),
      duration_minutes: z.number().int().min(0).max(1440).optional(),
      is_free_preview: z.boolean().optional(),
      sort_order: z.number().int().min(0).optional(),
    },
    wrap(({ course_slug, lesson_id, ...body }) =>
      client.request(
        'PATCH',
        `/api/v1/courses/${encodeURIComponent(course_slug)}/lessons/${lesson_id}`,
        { body },
      ),
    ),
  );

  server.tool(
    'delete_course_lesson',
    'Supprime une leçon d’une formation.',
    {
      course_slug: z.string().min(1),
      lesson_id: z.number().int().positive(),
    },
    wrap(({ course_slug, lesson_id }) =>
      client.request(
        'DELETE',
        `/api/v1/courses/${encodeURIComponent(course_slug)}/lessons/${lesson_id}`,
      ),
    ),
  );

  server.tool(
    'reorder_course_lessons',
    'Réordonne les leçons d’une formation en fournissant la liste ordonnée des IDs de leçons.',
    {
      course_slug: z.string().min(1),
      lesson_ids: z.array(z.number().int().positive()).min(1),
    },
    wrap(({ course_slug, lesson_ids }) =>
      client.request('POST', `/api/v1/courses/${encodeURIComponent(course_slug)}/lessons/reorder`, {
        body: { lesson_ids },
      }),
    ),
  );

  // =========================================================================
  // PROPOSALS (PROPOSITIONS CLIENTS)
  // =========================================================================
  const proposalStatuses = z.enum([
    'draft',
    'ready',
    'sent',
    'viewed',
    'responded',
    'accepted',
    'archived',
  ]);

  const proposalBrickSchema = z.object({
    source_brick_id: z.number().int().positive().optional(),
    title: z.string().min(1),
    badge_label: z.string().optional(),
    typical_duration: z.string().optional(),
    why_it_matters: z.string().min(1),
    deliverables: z.array(z.string()).optional(),
    client_impact: z.string().optional(),
    is_optional: z.boolean().optional(),
    selected_by_default: z.boolean().optional(),
    price_xaf: z.number().min(0).optional(),
    price_eur: z.number().min(0).optional(),
  });

  const proposalPhaseSchema = z.object({
    phase: z.string().min(1),
    title: z.string().min(1),
    duration: z.string().optional(),
    description: z.string().optional(),
    linked_brick: z.string().optional(),
  });

  const proposalProofSchema = z.object({
    source_proof_id: z.number().int().positive().optional(),
    title: z.string().min(1),
    category: z.string().optional(),
    result_label: z.string().optional(),
    context: z.string().optional(),
    image: z.string().optional(),
    video_url: z.string().url().optional(),
    video_path: z.string().optional(),
    media_aspect: z.string().optional(),
    external_url: z.string().url().optional(),
    caption: z.string().optional(),
  });

  const proposalQuestionSchema = z.object({
    id: z.string().optional(),
    question: z.string().min(1),
    type: z.enum(['yes_no_unsure', 'text']).optional(),
    helper_text: z.string().optional(),
    required: z.boolean().optional(),
  });

  const proposalBudgetOptionSchema = z.object({
    name: z.string().min(1),
    tagline: z.string().optional(),
    price_xaf: z.number().min(0).optional(),
    price_eur: z.number().min(0).optional(),
    is_recommended: z.boolean().optional(),
    features: z.array(z.string()).optional(),
  });

  server.tool(
    'list_proposal_templates',
    'Liste les modèles métiers du Studio de Propositions (BTP, Commerce, Services, PME…).',
    {
      include_inactive: z.boolean().optional(),
    },
    wrap((query) => client.request('GET', '/api/v1/proposal-templates', { query })),
  );

  server.tool(
    'list_proposal_bricks',
    'Liste les briques d’offres réutilisables (filtrables par category).',
    {
      category: z.string().optional(),
      include_inactive: z.boolean().optional(),
    },
    wrap((query) => client.request('GET', '/api/v1/proposal-bricks', { query })),
  );

  server.tool(
    'list_proposal_proofs',
    'Liste les preuves réutilisables (captures SERP, Ads, flyers, vidéos IA).',
    {
      category: z.string().optional(),
      include_inactive: z.boolean().optional(),
    },
    wrap((query) => client.request('GET', '/api/v1/proposal-proofs', { query })),
  );

  server.tool(
    'list_proposals',
    'Liste les propositions clients (filtre par status, is_active, search).',
    {
      status: z.enum(['all', 'draft', 'ready', 'sent', 'viewed', 'responded', 'accepted', 'archived']).optional(),
      is_active: z.boolean().optional(),
      search: z.string().optional(),
      per_page: z.number().int().min(1).max(100).optional(),
      page: z.number().int().min(1).optional(),
    },
    wrap((query) => client.request('GET', '/api/v1/proposals', { query })),
  );

  server.tool(
    'get_proposal',
    'Récupère une proposition client par son slug avec public_url, preview_url, pdf_url, admin_url, whatsapp_send_url et les 10 dernières réponses.',
    {
      slug: z.string().min(1),
    },
    wrap(({ slug }) => client.request('GET', `/api/v1/proposals/${encodeURIComponent(slug)}`)),
  );

  server.tool(
    'create_proposal',
    'Crée une proposition stratégique client (BROUILLON et INACTIVE par défaut : status="draft", is_active=false). Peut être pré-remplie depuis template_id / template_slug et enrichie avec brick_ids, proof_ids et case_study_ids. Retourne public_url, preview_url, pdf_url, admin_url et whatsapp_send_url.',
    {
      client_name: z.string().min(1),
      title: z.string().optional().describe('Requis si template_id et template_slug sont absents.'),
      template_id: z.number().int().positive().optional(),
      template_slug: z.string().optional(),
      company_name: z.string().optional(),
      sector: z.string().optional(),
      client_whatsapp: z.string().optional(),
      client_email: z.string().email().optional(),
      slug: z.string().optional(),
      hero_subtitle: z.string().optional(),
      intro_message: z.string().optional(),
      intro_media_url: z.string().url().optional(),
      intro_media_path: z.string().optional(),
      intro_media_label: z.string().optional(),
      key_highlights: z.array(z.string()).optional(),
      understood_context: z.string().optional(),
      understood_goals: z.array(z.string()).optional(),
      show_reframing: z.boolean().optional(),
      reframing_title: z.string().optional(),
      reframing_before_title: z.string().optional(),
      reframing_before_points: z.array(z.string()).optional(),
      reframing_after_title: z.string().optional(),
      reframing_after_points: z.array(z.string()).optional(),
      reframing_takeaway: z.string().optional(),
      reframing_image: z.string().optional(),
      bricks: z.array(proposalBrickSchema).optional(),
      brick_ids: z.array(z.number().int().positive()).optional(),
      allow_brick_selection: z.boolean().optional(),
      show_roadmap: z.boolean().optional(),
      roadmap_title: z.string().optional(),
      roadmap_phases: z.array(proposalPhaseSchema).optional(),
      case_study_ids: z.array(z.number().int().positive()).optional(),
      custom_proofs: z.array(proposalProofSchema).optional(),
      proof_ids: z.array(z.number().int().positive()).optional(),
      show_questions: z.boolean().optional(),
      questions_title: z.string().optional(),
      questions_intro: z.string().optional(),
      questions: z.array(proposalQuestionSchema).optional(),
      show_budget: z.boolean().optional(),
      budget_title: z.string().optional(),
      budget_disclaimer: z.string().optional(),
      currency: z.enum(['XAF', 'EUR', 'BOTH']).optional(),
      budget_options: z.array(proposalBudgetOptionSchema).optional(),
      whatsapp_number_override: z.string().optional(),
      whatsapp_cta_label: z.string().optional(),
      whatsapp_prefill_message: z.string().optional(),
      booking_url_override: z.string().url().optional(),
      status: proposalStatuses.optional(),
      is_active: z.boolean().optional(),
      allow_pdf_download: z.boolean().optional(),
      notify_on_open: z.boolean().optional(),
      notify_on_response: z.boolean().optional(),
      access_code: z.string().optional(),
      expires_at: z.string().optional(),
    },
    wrap((body) => client.request('POST', '/api/v1/proposals', { body })),
  );

  server.tool(
    'update_proposal',
    'Met à jour partiellement une proposition client (append_brick_ids et append_proof_ids permettent d’ajouter sans écraser l’existant). Activer is_active=true ou passer en ready/sent/accepted exige la permission content:publish.',
    {
      slug: z.string().min(1),
      new_slug: z.string().optional(),
      client_name: z.string().optional(),
      company_name: z.string().nullable().optional(),
      sector: z.string().nullable().optional(),
      client_whatsapp: z.string().nullable().optional(),
      client_email: z.string().email().nullable().optional(),
      title: z.string().optional(),
      hero_subtitle: z.string().nullable().optional(),
      intro_message: z.string().nullable().optional(),
      intro_media_url: z.string().url().nullable().optional(),
      intro_media_path: z.string().nullable().optional(),
      intro_media_label: z.string().nullable().optional(),
      key_highlights: z.array(z.string()).optional(),
      understood_context: z.string().nullable().optional(),
      understood_goals: z.array(z.string()).optional(),
      show_reframing: z.boolean().optional(),
      reframing_title: z.string().nullable().optional(),
      reframing_before_title: z.string().nullable().optional(),
      reframing_before_points: z.array(z.string()).optional(),
      reframing_after_title: z.string().nullable().optional(),
      reframing_after_points: z.array(z.string()).optional(),
      reframing_takeaway: z.string().nullable().optional(),
      reframing_image: z.string().nullable().optional(),
      bricks: z.array(proposalBrickSchema).optional(),
      append_brick_ids: z.array(z.number().int().positive()).optional(),
      allow_brick_selection: z.boolean().optional(),
      show_roadmap: z.boolean().optional(),
      roadmap_title: z.string().nullable().optional(),
      roadmap_phases: z.array(proposalPhaseSchema).optional(),
      case_study_ids: z.array(z.number().int().positive()).optional(),
      custom_proofs: z.array(proposalProofSchema).optional(),
      append_proof_ids: z.array(z.number().int().positive()).optional(),
      show_questions: z.boolean().optional(),
      questions_title: z.string().nullable().optional(),
      questions_intro: z.string().nullable().optional(),
      questions: z.array(proposalQuestionSchema).optional(),
      show_budget: z.boolean().optional(),
      budget_title: z.string().nullable().optional(),
      budget_disclaimer: z.string().nullable().optional(),
      currency: z.enum(['XAF', 'EUR', 'BOTH']).optional(),
      budget_options: z.array(proposalBudgetOptionSchema).optional(),
      whatsapp_number_override: z.string().nullable().optional(),
      whatsapp_cta_label: z.string().nullable().optional(),
      whatsapp_prefill_message: z.string().nullable().optional(),
      booking_url_override: z.string().url().nullable().optional(),
      status: proposalStatuses.optional(),
      is_active: z.boolean().optional(),
      allow_pdf_download: z.boolean().optional(),
      notify_on_open: z.boolean().optional(),
      notify_on_response: z.boolean().optional(),
      access_code: z.string().optional(),
      clear_access_code: z.boolean().optional(),
      expires_at: z.string().nullable().optional(),
    },
    wrap(({ slug, new_slug, ...fields }) => {
      const body = { ...fields };
      if (new_slug !== undefined) {
        body.slug = new_slug;
      }
      return client.request('PATCH', `/api/v1/proposals/${encodeURIComponent(slug)}`, { body });
    }),
  );

  server.tool(
    'duplicate_proposal',
    'Duplique une proposition existante pour un nouveau client (brouillon et inactive par défaut).',
    {
      slug: z.string().min(1),
      client_name: z.string().optional(),
      company_name: z.string().optional(),
      sector: z.string().optional(),
      client_whatsapp: z.string().optional(),
      client_email: z.string().email().optional(),
      title: z.string().optional(),
      hero_subtitle: z.string().optional(),
      intro_message: z.string().optional(),
      is_active: z.boolean().optional(),
    },
    wrap(({ slug, ...body }) =>
      client.request('POST', `/api/v1/proposals/${encodeURIComponent(slug)}/duplicate`, { body }),
    ),
  );

  server.tool(
    'delete_proposal',
    'Supprime (soft-delete) une proposition client par son slug.',
    {
      slug: z.string().min(1),
    },
    wrap(({ slug }) => client.request('DELETE', `/api/v1/proposals/${encodeURIComponent(slug)}`)),
  );
}
