# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

MP Editorial Dashboard - a content management and editorial workflow system for mortgage industry publications. It features AI-powered news curation, article generation, and multi-channel content planning (MPDaily newsletter, magazine, website).

## Commands

```bash
# Development
npm run dev          # Start Vite dev server
npm run build        # Production build
npm run build:dev    # Development build
npm run lint         # Run ESLint
npm run preview      # Preview production build
```

## Tech Stack

- **Frontend**: React 18 + TypeScript + Vite
- **Styling**: Tailwind CSS + shadcn/ui (components in `src/components/ui/`)
- **State/Data**: TanStack Query (React Query) for server state
- **Routing**: React Router DOM
- **Backend**: Supabase (auth, database, edge functions)
- **AI Integration**: OpenAI (content generation), Perplexity (news search)

## Architecture

### Frontend Structure

- `src/pages/` - Route components (Index, Editorial, MPDailyPlanner, MagazinePlanner, etc.)
- `src/components/` - Feature-organized components:
  - `editorial/` - Draft editor, article workflow, content assistant
  - `llm/` - LLM prompt management, model configuration, usage analytics
  - `news/` - News items, briefing panel, clusters
  - `admin/` - API key management, settings
  - `ui/` - shadcn/ui base components
- `src/contexts/AuthContext.tsx` - Authentication state provider
- `src/hooks/` - Custom hooks (useLlmAnalytics, use-toast)
- `src/utils/` - Domain helpers (functionCategories, llmPromptsUtils, newsUtils)

### Backend (Supabase)

- `src/integrations/supabase/types.ts` - Auto-generated database types (DO NOT edit manually)
- `src/integrations/supabase/client.ts` - Supabase client instance
- `supabase/functions/` - Edge Functions for AI operations:
  - `fetch-perplexity-news` - News search via Perplexity API
  - `generate-article` - Article content generation
  - `analyze-article-content` - Content analysis
  - `scrape-article` - Web scraping
  - `magazine-research` - Editorial research

### Key Data Models

- **news** - Imported news items with relevance scores and cluster matching
- **articles** - Editorial content with WordPress sync capabilities
- **editor_briefs** - Story assignments and content planning
- **keyword_clusters** - Topic clusters for content categorization
- **llm_prompts** - Configurable AI prompts with model assignments
- **llm_usage_logs** - Token usage and cost tracking

### Content Workflow

News items flow: Import → Review in Briefing → Create Draft → Edit → Assign to destinations (MPDaily/Magazine/Website)

## Patterns

- Import Supabase client: `import { supabase } from "@/integrations/supabase/client"`
- Import UI components: `import { Button } from "@/components/ui/button"`
- Use `cn()` from `@/lib/utils` for conditional Tailwind classes
- User roles: admin, editor, writer, viewer (defined in `app_role` enum)

## API Keys

The app requires these secrets configured in Supabase Edge Functions:
- `OPENAI_API_KEY` - Content generation
- `PERPLEXITY_API_KEY` - News fetching
- `FRED_API_KEY` - Economic data (FRED API)

## MCP / Infrastructure
- Account: itmanager1341
- Supabase project ref: grebpkcwmurbxorodiyb
- Supabase dashboard: https://supabase.com/dashboard/project/grebpkcwmurbxorodiyb
- GitHub account: itmanager1341
- In Claude Desktop: use `supabase-itmanager1341` server
