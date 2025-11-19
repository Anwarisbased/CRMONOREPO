# CannaRewards API Development Tools

## OpenAPI Tools & Setup

This document outlines the standard procedures for working with the OpenAPI specification in this project.

## Authentication Details

The API uses Laravel Sanctum for authentication rather than JWT tokens. The OpenAPI specification has been updated to reflect this with `bearerFormat: Sanctum` instead of `bearerFormat: JWT`.

## 1. API Client Generation

### Generate TypeScript Client for Frontend

```bash
# Install openapi-generator-cli globally
npm install -g @openapitools/openapi-generator-cli

# Generate TypeScript client
openapi-generator generate \
  -i openapi.yaml \
  -g typescript-axios \
  -o frontend/src/api/generated \
  --additional-properties=npmName=@cannarewards/api-client,npmVersion=1.0.0
```

### Generate Laravel API Resources (Optional)

```bash
# Alternative: Generate Laravel server stub
openapi-generator generate \
  -i openapi.yaml \
  -g laravel \
  -o api-backend-generated
```

## 2. API Documentation Server

### Install & Run Swagger UI

```bash
# Install swagger-ui-dist locally
npm install swagger-ui-dist --save-dev

# Or run swagger UI using docker
docker run -p 8080:8080 -e SWAGGER_JSON=/openapi.yaml -v ${PWD}:/openapi.yaml swaggerapi/swagger-ui
```

### Alternative: ReDoc

```bash
# Using the Redoc CLI
npm install redoc-cli -g
redoc-cli serve openapi.yaml
# Or build static HTML
redoc-cli build openapi.yaml
```

## 3. API Testing

### Contract Testing with Dredd

```bash
# Install Dredd
npm install -g dredd

# Create configuration file (dredd.yml)
# Run contract tests
dredd openapi.yaml http://localhost:8000
```

### Using Prism for Mock Server

```bash
# Install Prism globally
npm install -g @stoplight/prism-cli

# Run mock server from OpenAPI spec
prism mock openapi.yaml
```

## 4. Validation & Linting

### Install Spectral for OpenAPI linting

```bash
npm install -g @stoplight/spectral-cli

# Validate against spectral rules
spectral lint openapi.yaml

# Use custom ruleset
spectral lint openapi.yaml --ruleset .spectral.yaml
```

## 5. GitHub Integration

### API Documentation in README

```markdown
[View Interactive API Documentation](https://petstore.swagger.io/?url=https://raw.githubusercontent.com/your-org/cannarewards-api/main/openapi.yaml)
```

## 6. Development Workflow Integration

### Pre-commit Hook for OpenAPI Validation

Create `.husky/pre-commit` script:
```bash
#!/usr/bin/env bash
npx spectral lint openapi.yaml
```

### GitHub Actions for API Validation

```yaml
name: API Validation
on: [push, pull_request]
jobs:
  validate-api:
    runs-on: ubuntu-latest
    steps:
    - uses: actions/checkout@v2
    - name: Validate OpenAPI spec
      run: |
        npm install -g @stoplight/spectral-cli
        spectral lint openapi.yaml
```

## 7. Frontend Integration Tips

### Auto-generated API Client Usage

The generated TypeScript client will provide strongly-typed functions:

```typescript
import { CannaRewardsApi } from './api/generated';

const api = new CannaRewardsApi();

// Login
const loginResponse = await api.authLogin({ 
  email: 'user@example.com', 
  password: 'password' 
});

// Get user profile
const profileResponse = await api.getUsersMeProfile(loginResponse.data.token);
```

## 8. Best Practices

1. Always validate OpenAPI spec before committing changes
2. Regenerate API clients when the OpenAPI spec changes
3. Keep the OpenAPI spec in sync with the actual API implementation
4. Use semantic versioning for API changes
5. Add proper descriptions and examples in the OpenAPI spec