# CannaRewards API

This is the Laravel-based backend API for the CannaRewards loyalty platform.

## API Development

This project uses OpenAPI 3.0 specification for API documentation and contract-first development approach.

Authentication is implemented using Laravel Sanctum, not JWT tokens. Sanctum provides a simpler token-based authentication system that works well for SPAs and mobile applications.

### OpenAPI Specification

The API is documented using OpenAPI 3.0 in the `openapi.yaml` file. This specification serves multiple purposes:

- Interactive API documentation
- Client code generation
- Server stub generation
- API testing and validation
- Contract testing

### API Development Workflow

1. **Design First**: Update the `openapi.yaml` file when adding new endpoints or modifying existing ones
2. **Validate**: Run `npm run api:validate` in the frontend directory to ensure the specification is valid
3. **Generate**: Run `npm run api:generate` in the frontend directory to regenerate the TypeScript API client
4. **Implement**: Implement the actual endpoints in Laravel to match the specification
5. **Test**: Use the mock server with `npm run api:mock` for frontend development before backend is ready

### Available Scripts

In the `frontend/` directory:

- `npm run api:generate` - Generate TypeScript API client from OpenAPI spec
- `npm run api:validate` - Validate the OpenAPI specification
- `npm run api:mock` - Start a mock server based on the OpenAPI spec

### API Documentation

- Interactive documentation is available by running Swagger UI
- See `API_DOCUMENTATION.md` for developer-focused documentation
- See `API_DEVELOPMENT_TOOLS.md` for development tools and procedures

### Best Practices

- Always update the OpenAPI spec before implementing new endpoints
- Include examples and proper descriptions for all endpoints
- Follow the established patterns for request/response formats
- Use standard HTTP status codes appropriately
- Implement proper error responses that match the specification
